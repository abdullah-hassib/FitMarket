<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegratedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_membership_billing_reconciles_with_finance_using_the_shared_session(): void
    {
        foreach (['trainee', 'accountant', 'admin'] as $role) {
            User::create(['username' => $role, 'name' => ucfirst($role), 'email' => "$role@example.test",
                'password' => 'fictional-test-password', 'role' => $role]);
        }
        $this->getJson('/api/payroll?month=2026-12')->assertUnauthorized();
        $this->getJson('/api/finance/summary')->assertUnauthorized();

        $this->signIn('trainee');
        $ownerId = User::where('username', 'trainee')->value('id');
        $this->postJson('/api/profiles', ['userId' => $ownerId, 'name' => 'Demo trainee', 'email' => 'trainee@example.test'])
            ->assertCreated();
        $this->getJson("/api/profiles/$ownerId")->assertOk()->assertJsonPath('name', 'Demo trainee');
        $this->getJson('/api/payroll?month=2026-12')->assertForbidden();
        $this->getJson('/api/finance/summary')->assertForbidden();
        $sub = $this->postJson('/api/memberships', ['planId' => 'basic'])->assertCreated()->json('data.id');
        $invoice = $this->postJson('/api/invoices', ['subscriptionId' => $sub])->assertCreated()->json('data.id');
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertCreated();
        $this->postJson("/api/invoices/$invoice/pay", ['method' => 'test-visa'])->assertOk();
        $this->postJson("/api/memberships/$sub/cancel")->assertOk();
        $this->postJson("/api/invoices/$invoice/refund")->assertCreated();

        $this->signIn('accountant');
        $this->getJson("/api/profiles/$ownerId")->assertForbidden();
        $this->getJson("/api/invoices/$invoice")->assertNotFound();
        $this->getJson('/api/payroll?month=2026-12')->assertOk()->assertJsonPath('sales', []);
        $this->getJson('/api/finance/summary?department=Training')->assertOk()
            ->assertJsonPath('totals.income', 500)->assertJsonPath('totals.expenses', 500)->assertJsonPath('totals.balance', 0);
        $this->getJson('/api/finance/entries?department=Training')->assertOk()->assertJsonCount(2, 'data');

        $this->signIn('admin');
        $this->getJson("/api/profiles/$ownerId")->assertOk();
        $this->getJson('/api/payroll/report?month=2026-12')->assertOk();
        $this->getJson('/api/finance/summary')->assertOk();
    }

    private function signIn(string $username): void
    {
        app('auth')->forgetGuards();
        $login = $this->postJson('/api/session', ['username' => $username, 'password' => 'fictional-test-password'])
            ->assertOk()->assertJsonPath('user.role', $username);
        $cookie = $login->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        app('auth')->forgetGuards();
        $this->getJson('/api/session')->assertOk()->assertJsonPath('user.role', $username);
    }
}
