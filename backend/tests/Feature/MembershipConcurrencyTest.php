<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MembershipConcurrencyTest extends TestCase
{
    public function test_two_mysql_workers_create_at_most_one_pending_membership(): void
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

        $workers = [
            $this->worker($database, $owner->id, 'basic'),
            $this->worker($database, $owner->id, 'premium'),
        ];

        try {
            DB::beginTransaction();
            try {
                User::query()->lockForUpdate()->findOrFail($owner->id);
                foreach ($workers as $worker) {
                    $worker->start();
                }
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'READY')));
                }
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->isRunning(), 'Each independent request must wait for the same owner row.');
                }
            } finally {
                DB::rollBack(); // Release the test gate. This transaction performed no writes.
            }

            $outcomes = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $outcomes[] = trim(str_replace('READY', '', $worker->getOutput()));
            }
            $this->assertEqualsCanonicalizing(['CREATED', 'CONFLICT'], $outcomes);

            $history = $this->actingAs($owner, 'web')->getJson('/api/memberships')
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'pending');
            $id = $history->json('data.0.id');
            $this->getJson("/api/memberships/$id")->assertOk()->assertJsonPath('data.id', $id);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(0);
            }
        }
    }

    private function worker(string $database, int $ownerId, string $planId): Process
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
            $plan = App\Models\MembershipPlan::findOrFail(getenv('MEMBERSHIP_TEST_PLAN'));
            echo "READY\n";
            flush();
            try {
                app(App\Services\Memberships::class)->request($user, $plan);
                echo "CREATED\n";
            } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                if ($exception->getStatusCode() !== 409) throw $exception;
                echo "CONFLICT\n";
            }
            PHP;

        return new Process([PHP_BINARY], base_path(), [
            'MEMBERSHIP_TEST_DATABASE' => $database,
            'MEMBERSHIP_TEST_OWNER' => (string) $ownerId,
            'MEMBERSHIP_TEST_PLAN' => $planId,
        ], $code, 15);
    }
}
