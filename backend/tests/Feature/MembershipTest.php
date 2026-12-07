<?php

namespace Tests\Feature;

use App\Models\MembershipStatus;
use App\Models\MembershipSubscription;
use App\Models\User;
use App\Services\Memberships;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_has_all_original_plans_and_benefits(): void
    {
        $this->getJson('/api/membership-plans')->assertOk()->assertExactJson(['data' => [
            ['id' => 'basic', 'name' => 'Standard', 'priceEGP' => 500, 'durationMonths' => 1,
                'benefits' => ['Gym access', 'Basic equipment']],
            ['id' => 'standard', 'name' => 'Premium', 'priceEGP' => 1200, 'durationMonths' => 3,
                'benefits' => ['Gym access', 'Group classes', 'Fitness assessment']],
            ['id' => 'premium', 'name' => 'Deluxe', 'priceEGP' => 4000, 'durationMonths' => 12,
                'benefits' => ['Full gym access', 'Group classes', 'Personal training sessions', 'Fitness assessment']],
        ]]);
    }

    public function test_trainee_request_is_pending_and_can_be_read_on_a_later_request(): void
    {
        $owner = $this->signIn();
        $id = $this->postJson('/api/memberships', ['planId' => 'standard'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.canCancel', true)
            ->assertJsonPath('data.startDate', null)
            ->assertJsonMissingPath('data.userId')
            ->json('data.id');

        $this->assertDatabaseHas('membership_subscriptions', [
            'id' => $id, 'user_id' => $owner->id, 'plan_id' => 'standard',
            'status' => 'pending', 'price_cents' => 120000, 'duration_months' => 3,
        ]);
        $this->getJson('/api/memberships')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/memberships/$id")->assertOk()->assertJsonPath('data.status', 'pending');
    }

    public function test_requests_require_authentication_and_the_trainee_role(): void
    {
        $this->getJson('/api/memberships')->assertUnauthorized();
        $this->postJson('/api/memberships', ['planId' => 'basic'])->assertUnauthorized();
        $id = '6c93689d-e61a-4f3b-a502-ef48c5582c8f';
        $this->getJson("/api/memberships/$id")->assertUnauthorized();
        $this->postJson("/api/memberships/$id/cancel")->assertUnauthorized();

        foreach (['admin', 'accountant'] as $role) {
            $this->signIn($role);
            $this->postJson('/api/memberships', ['planId' => 'basic'])->assertForbidden();
        }
        $this->assertDatabaseCount('membership_subscriptions', 0);
    }

    public function test_rejects_invalid_plans_and_client_controlled_ownership_and_status(): void
    {
        $this->signIn();
        $this->postJson('/api/memberships', ['planId' => 'invented'])->assertUnprocessable()
            ->assertJsonValidationErrors('planId');
        $this->postJson('/api/memberships', ['planId' => 'basic', 'userId' => 123, 'status' => 'active'])
            ->assertUnprocessable()->assertJsonValidationErrors(['userId', 'status']);
        $this->assertDatabaseCount('membership_subscriptions', 0);
    }

    public function test_other_users_cannot_list_view_or_cancel_a_trainees_request(): void
    {
        $owner = $this->signIn();
        $id = $this->requestBasic();

        foreach (['trainee', 'admin'] as $role) {
            $this->signIn($role);
            $this->getJson('/api/memberships')->assertOk()->assertExactJson(['data' => []]);
            $this->getJson("/api/memberships/$id")->assertNotFound();
            $this->postJson("/api/memberships/$id/cancel")->assertNotFound();
        }
        $this->assertDatabaseHas('membership_subscriptions', ['id' => $id, 'user_id' => $owner->id, 'status' => 'pending']);
    }

    public function test_pending_and_active_subscriptions_both_block_a_second_request(): void
    {
        $owner = $this->signIn();
        $id = $this->requestBasic();
        $this->postJson('/api/memberships', ['planId' => 'premium'])->assertConflict();
        $this->postJson("/api/memberships/$id/activate")->assertNotFound();
        app(Memberships::class)->activateAfterPayment($owner->id, $id);
        $this->postJson('/api/memberships', ['planId' => 'premium'])->assertConflict();
        $this->assertDatabaseCount('membership_subscriptions', 1);
    }

    public function test_pending_request_can_be_withdrawn_once_and_replaced(): void
    {
        $owner = $this->signIn();
        $id = $this->requestBasic();
        $this->travel(30)->days();
        $this->postJson("/api/memberships/$id/cancel")->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.canCancel', false)
            ->assertJsonPath('data.startDate', null);
        $this->assertNotNull(MembershipSubscription::findOrFail($id)->cancelled_at);
        $this->postJson("/api/memberships/$id/cancel")->assertConflict();
        $this->postJson('/api/memberships', ['planId' => 'standard'])->assertCreated();

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Only pending memberships can be activated.');
        app(Memberships::class)->activateAfterPayment($owner->id, $id);
    }

    public function test_active_cancellation_includes_the_exact_seven_day_boundary(): void
    {
        $this->travelTo(now()->startOfSecond());
        $owner = $this->signIn();
        $id = $this->requestBasic();
        app(Memberships::class)->activateAfterPayment($owner->id, $id);
        $this->travel(168)->hours();
        $this->getJson("/api/memberships/$id")->assertJsonPath('data.canCancel', true);
        $this->postJson("/api/memberships/$id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_activation_clamps_month_end_and_expired_membership_can_be_replaced(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 31)->startOfDay());
        $owner = $this->signIn();
        $id = $this->requestBasic();
        $active = app(Memberships::class)->activateAfterPayment($owner->id, $id);
        $this->assertSame(MembershipStatus::Active, $active->status);
        $this->assertSame('2026-02-28', $active->ends_at->toDateString());

        $this->travelTo($active->starts_at->addHours(168)->addSecond());
        $this->getJson("/api/memberships/$id")->assertJsonPath('data.canCancel', false);
        $this->postJson("/api/memberships/$id/cancel")->assertConflict();
        $this->travelTo($active->ends_at);
        $this->getJson("/api/memberships/$id")->assertJsonPath('data.status', 'expired');
        $this->postJson("/api/memberships/$id/cancel")->assertConflict();
        $this->postJson('/api/memberships', ['planId' => 'premium'])->assertCreated();
    }

    private function signIn(string $role = 'trainee'): User
    {
        $username = 'trainee-'.Str::uuid();
        $user = User::create([
            'username' => $username, 'name' => $username, 'email' => $username.'@example.test',
            'password' => 'fixture-password', 'role' => $role,
        ]);
        app('auth')->forgetGuards();
        $this->actingAs($user, 'web');

        return $user;
    }

    private function requestBasic(): string
    {
        return $this->postJson('/api/memberships', ['planId' => 'basic'])->assertCreated()->json('data.id');
    }
}
