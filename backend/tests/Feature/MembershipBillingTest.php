<?php

namespace Tests\Feature;

use App\Mail\MembershipConfirmed;
use App\Models\MembershipSubscription;
use App\Models\User;
use App\Services\FinanceEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MembershipBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_uses_server_price_and_retries_return_the_same_invoice_without_income(): void
    {
        $owner = $this->signIn();
        $subscription = $this->requestMembership();
        $this->postJson('/api/invoices', ['subscriptionId' => $subscription, 'amountCents' => 1])->assertUnprocessable();
        $invoice = $this->issue($subscription);
        $this->assertDatabaseHas('membership_invoices', [
            'id' => $invoice, 'subscription_id' => $subscription, 'user_id' => $owner->id, 'amount_cents' => 50000,
        ]);
        $this->postJson('/api/invoices', ['subscriptionId' => $subscription])->assertOk()->assertJsonPath('data.id', $invoice);
        $this->getJson('/api/invoices')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/invoices/$invoice")->assertOk()->assertJsonPath('data.status', 'unpaid');
        $this->assertDatabaseCount('budget_entries', 0);
    }

    public function test_decline_preserves_pending_membership_and_approval_creates_one_payment_and_income(): void
    {
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa', 'cvv' => '000'])->assertUnprocessable();
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'approved'])->assertUnprocessable();
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-decline'])->assertUnprocessable();
        $this->assertDatabaseHas('membership_invoices', ['id' => $invoice, 'status' => 'unpaid']);
        $this->assertDatabaseHas('membership_subscriptions', ['id' => $subscription, 'status' => 'pending']);
        $this->assertDatabaseCount('membership_payments', 0);
        $this->assertDatabaseCount('budget_entries', 0);
        $payment = $this->pay($invoice);
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-mastercard'])->assertOk()
            ->assertJsonPath('data.id', $payment)->assertJsonPath('data.method', 'test-visa');
        $this->getJson('/api/payments')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('membership_subscriptions', ['id' => $subscription, 'status' => 'active']);
        $this->assertDatabaseHas('membership_invoices', ['id' => $invoice, 'status' => 'paid']);
        $this->assertDatabaseCount('membership_payments', 1);
        $this->assertDatabaseCount('budget_entries', 1);
        $this->assertDatabaseHas('budget_entries', ['source' => 'membership', 'source_id' => $invoice, 'type' => 'income', 'amount_cents' => 50000]);
    }

    public function test_approved_payment_sends_one_confirmation_with_the_current_plan_name(): void
    {
        Mail::fake();
        $owner = $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);

        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-decline'])->assertUnprocessable();
        Mail::assertNothingSent();

        $paymentId = $this->pay($invoice);
        Mail::assertSent(MembershipConfirmed::class, function (MembershipConfirmed $mail) use ($owner) {
            return $mail->hasTo($owner->email)
                && $mail->memberName === $owner->name
                && $mail->planName === 'Standard'
                && $mail->durationMonths === 1
                && $mail->amountCents === 50000;
        });
        Mail::assertSentCount(1);

        // An idempotent retry must not send another confirmation.
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-mastercard'])
            ->assertOk()->assertJsonPath('data.id', $paymentId);
        Mail::assertSentCount(1);
    }

    public function test_withdrawal_voids_unpaid_invoice_and_rejects_payment_or_refund(): void
    {
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->postJson("/api/memberships/$subscription/cancel")->assertOk();
        $this->getJson("/api/invoices/$invoice")->assertJsonPath('data.status', 'void');
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertConflict();
        $this->postJson("/api/invoices/$invoice/refund")->assertConflict();
        $neverInvoiced = $this->requestMembership();
        $this->postJson("/api/memberships/$neverInvoiced/cancel")->assertOk();
        $this->postJson('/api/invoices', ['subscriptionId' => $neverInvoiced])->assertConflict();
        $this->assertDatabaseCount('budget_entries', 0);
    }

    public function test_refund_requires_eligible_cancellation_and_posts_one_full_reversal(): void
    {
        $this->travelTo(now()->startOfSecond());
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $payment = $this->pay($invoice);
        $this->postJson("/api/invoices/$invoice/refund")->assertConflict();

        $this->travel(168)->hours();
        $this->postJson("/api/memberships/$subscription/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->getJson("/api/invoices/$invoice")->assertJsonPath('data.status', 'paid')->assertJsonPath('data.canRefund', true);
        $this->assertDatabaseCount('membership_refunds', 0);
        $this->travel(10)->days(); // Eligibility is measured at cancellation, not request time.
        $this->postJson("/api/invoices/$invoice/refund", ['amountCents' => 100000])->assertUnprocessable();
        $refund = $this->postJson("/api/invoices/$invoice/refund")->assertCreated()
            ->assertJsonPath('data.paymentId', $payment)->assertJsonPath('data.amountCents', 50000)->json('data.id');
        $this->postJson("/api/invoices/$invoice/refund")->assertConflict();
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertConflict();
        $this->getJson('/api/refunds')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $refund);
        $this->getJson("/api/invoices/$invoice")->assertJsonPath('data.status', 'refunded')->assertJsonPath('data.canRefund', false);
        $original = \App\Models\BudgetEntry::where('source_id', $invoice)->firstOrFail();
        $this->assertDatabaseHas('budget_entries', [
            'source_id' => $refund, 'type' => 'expense', 'amount_cents' => 50000, 'reverses_id' => $original->id,
        ]);
        $this->assertDatabaseCount('membership_payments', 1);
        $this->assertDatabaseCount('budget_entries', 2);
    }

    public function test_late_cancellations_cannot_be_refunded(): void
    {
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->pay($invoice);
        $this->travel(8)->days();
        $this->postJson("/api/memberships/$subscription/cancel")->assertConflict();
        // Historical cancelled records must also meet the refund deadline.
        $record = MembershipSubscription::findOrFail($subscription);
        $record->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
        $this->getJson("/api/invoices/$invoice")->assertJsonPath('data.canRefund', false);
        $this->postJson("/api/invoices/$invoice/refund")->assertConflict();
    }

    public function test_billing_is_private_to_the_authenticated_owner(): void
    {
        foreach (['/api/invoices', '/api/payments', '/api/refunds'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        $this->postJson('/api/invoices')->assertUnauthorized();
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->pay($invoice);
        $this->signIn();
        $this->getJson('/api/invoices')->assertExactJson(['data' => []]);
        $this->getJson('/api/payments')->assertExactJson(['data' => []]);
        $this->getJson('/api/refunds')->assertExactJson(['data' => []]);
        $this->postJson('/api/invoices', ['subscriptionId' => $subscription])->assertNotFound();
        $this->getJson("/api/invoices/$invoice")->assertNotFound();
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertNotFound();
        $this->postJson("/api/invoices/$invoice/refund")->assertNotFound();
    }

    public function test_finance_failure_rolls_back_payment_and_activation(): void
    {
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->mock(FinanceEvents::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Finance failure'));
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertServerError();
        $this->assertDatabaseHas('membership_invoices', ['id' => $invoice, 'status' => 'unpaid']);
        $this->assertDatabaseHas('membership_subscriptions', ['id' => $subscription, 'status' => 'pending']);
        $this->assertDatabaseCount('membership_payments', 0);
        $this->assertDatabaseCount('budget_entries', 0);
    }

    public function test_finance_failure_rolls_back_refund_but_preserves_the_paid_record(): void
    {
        $this->signIn();
        $subscription = $this->requestMembership();
        $invoice = $this->issue($subscription);
        $this->pay($invoice);
        $this->postJson("/api/memberships/$subscription/cancel")->assertOk();
        $this->mock(FinanceEvents::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Finance failure'));
        $this->postJson("/api/invoices/$invoice/refund")->assertServerError();
        $this->assertDatabaseHas('membership_invoices', ['id' => $invoice, 'status' => 'paid']);
        $this->assertDatabaseCount('membership_refunds', 0);
        $this->assertDatabaseCount('membership_payments', 1);
        $this->assertDatabaseCount('budget_entries', 1);
    }

    private function signIn(): User
    {
        $name = 'billing-'.Str::uuid();
        $user = User::create(['username' => $name, 'name' => $name, 'email' => $name.'@example.test',
            'password' => 'fictional-test-password', 'role' => 'trainee']);
        app('auth')->forgetGuards();
        $this->actingAs($user, 'web');

        return $user;
    }

    private function requestMembership(): string
    {
        return $this->postJson('/api/memberships', ['planId' => 'basic'])->assertCreated()->json('data.id');
    }

    private function issue(string $subscription): string
    {
        return $this->postJson('/api/invoices', ['subscriptionId' => $subscription])->assertCreated()
            ->assertJsonPath('data.amountCents', 50000)->assertJsonPath('data.status', 'unpaid')->json('data.id');
    }

    private function pay(string $invoice): string
    {
        return $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertCreated()->json('data.id');
    }
}
