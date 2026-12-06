<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\MembershipPlan;
use App\Models\ShopProduct;
use Illuminate\Database\Eloquent\Model;
use App\Services\Memberships;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MembershipConcurrencyTest extends TestCase
{
    public function test_two_mysql_workers_create_at_most_one_pending_membership(): void
    {
        [$database, $owner] = $this->fixture();
        $outcomes = $this->race($owner, [
            $this->worker($database, $owner->id, 'request', 'basic'),
            $this->worker($database, $owner->id, 'request', 'premium'),
        ]);
        $this->assertEqualsCanonicalizing(['CREATED', 'CONFLICT'], $outcomes);

        $history = $this->actingAs($owner, 'web')->getJson('/api/memberships')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'pending');
        $id = $history->json('data.0.id');
        $this->getJson("/api/memberships/$id")->assertOk()->assertJsonPath('data.id', $id);
    }

    public function test_concurrent_billing_retries_preserve_one_invoice_payment_and_refund(): void
    {
        [$database, $owner] = $this->fixture();
        $membership = app(Memberships::class)->request($owner, MembershipPlan::findOrFail('basic'));
        $race = fn (string $operation, string $id): array => $this->race($owner, [
            $this->worker($database, $owner->id, $operation, $id),
            $this->worker($database, $owner->id, $operation, $id),
        ]);
        $invoices = $race('issue', $membership->id);
        $this->assertSame($invoices[0], $invoices[1]);
        $invoiceId = $invoices[0];
        $this->assertDatabaseHas('membership_invoices', ['id' => $invoiceId, 'status' => 'unpaid']);
        $payments = $race('pay', $invoiceId);
        $this->assertSame($payments[0], $payments[1]);
        $this->assertDatabaseHas('membership_payments', ['id' => $payments[0], 'invoice_id' => $invoiceId]);
        app(Memberships::class)->cancel($owner, $membership->id);
        $refunds = $race('refund', $invoiceId);
        $this->assertContains('CONFLICT', $refunds);
        $refundId = array_values(array_diff($refunds, ['CONFLICT']))[0];
        $this->assertDatabaseHas('membership_refunds', ['id' => $refundId, 'payment_id' => $payments[0]]);
        $this->assertSame(2, DB::table('budget_entries')->where('source', 'membership')
            ->whereIn('source_id', [$invoiceId, $refundId])->count());
        $this->actingAs($owner, 'web')->getJson("/api/invoices/$invoiceId")
            ->assertOk()->assertJsonPath('data.status', 'refunded');
    }

    private function fixture(): array
    {
        if (getenv('RUN_MYSQL_MEMBERSHIP_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Run separately against a migrated, disposable MySQL database.');
        }

        $database = DB::connection()->getDatabaseName();
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertStringStartsWith('fitmarket_memberships_test_', $database);
        $this->assertSame($database, DB::selectOne('SELECT DATABASE() AS name')->name);

        $username = 'concurrency-'.Str::uuid();
        $owner = User::create([
            'username' => $username,
            'name' => 'Membership concurrency fixture',
            'email' => $username.'@example.test',
            'password' => 'fictional-test-password',
            'role' => 'trainee',
        ]);

        return [$database, $owner];
    }

    public function test_concurrent_buyers_cannot_oversell_last_unit(): void
    {
        [$database, $first] = $this->fixture();
        [, $second] = $this->fixture();
        $product = ShopProduct::findOrFail(1);
        $product->update(['stock' => 1]);
        $outcomes = $this->race($product, [
            $this->worker($database, $first->id, 'checkout', (string) Str::uuid()),
            $this->worker($database, $second->id, 'checkout', (string) Str::uuid()),
        ]);
        $this->assertContains('CONFLICT', $outcomes);
        $order = (int) array_values(array_diff($outcomes, ['CONFLICT']))[0];
        $this->assertDatabaseHas('shop_orders', ['id' => $order, 'total_cents' => 250000]);
        $this->assertDatabaseHas('shop_products', ['id' => 1, 'stock' => 0]);
        $this->assertDatabaseHas('budget_entries', ['source' => 'order', 'source_id' => (string) $order]);
    }

    private function race(Model $gate, array $workers): array
    {
        try {
            DB::beginTransaction();
            try {
                $gate->newQuery()->lockForUpdate()->findOrFail($gate->getKey());
                foreach ($workers as $worker) {
                    $worker->start();
                }
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'READY')));
                }
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->isRunning(), 'Both requests must wait for the locked fixture.');
                }
            } finally {
                DB::rollBack(); // Release the test gate. This transaction performed no writes.
            }

            $outcomes = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $outcomes[] = trim(str_replace('READY', '', $worker->getOutput()));
            }
            return $outcomes;
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(0);
            }
        }
    }

    private function worker(string $database, int $ownerId, string $operation, string $id): Process
    {
        $code = <<<'PHP'
            <?php
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            if (DB::connection()->getDriverName() !== 'mysql'
                || DB::selectOne('SELECT DATABASE() AS name')->name !== getenv('MEMBERSHIP_TEST_DATABASE')) {
                exit(2);
            }
            $user = App\Models\User::findOrFail(getenv('MEMBERSHIP_TEST_OWNER'));
            $operation = getenv('MEMBERSHIP_TEST_OPERATION');
            $id = getenv('MEMBERSHIP_TEST_ID');
            echo "READY\n";
            flush();
            try {
                $result = match ($operation) {
                    'request' => app(App\Services\Memberships::class)->request($user, App\Models\MembershipPlan::findOrFail($id)),
                    'issue' => app(App\Services\MembershipBilling::class)->issue($user->id, $id),
                    'pay' => app(App\Services\MembershipBilling::class)->pay($user->id, $id, 'test-visa'),
                    'refund' => app(App\Services\MembershipBilling::class)->refund($user->id, $id),
                    'checkout' => app(App\Services\ShopCheckout::class)->place($user, [
                        'checkoutKey' => $id, 'method' => 'test-visa',
                        'items' => [['productId' => 1, 'quantity' => 1]],
                    ]),
                };
                echo $operation === 'request' ? "CREATED\n" : $result->id."\n";
            } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                if ($exception->getStatusCode() !== 409) throw $exception;
                echo "CONFLICT\n";
            }
            PHP;

        return new Process([PHP_BINARY], base_path(), [
            'MEMBERSHIP_TEST_DATABASE' => $database,
            'MEMBERSHIP_TEST_OWNER' => (string) $ownerId,
            'MEMBERSHIP_TEST_OPERATION' => $operation,
            'MEMBERSHIP_TEST_ID' => $id,
        ], $code, 15);
    }
}
