<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\MembershipSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $username): User
    {
        return User::create([
            'username' => $username,
            'name' => ucfirst($username),
            'email' => $username.'@example.test',
            'password' => 'fictional-test-password',
            'role' => $role,
        ]);
    }

    public function test_only_admin_can_list_edit_roles_or_delete_users(): void
    {
        $trainee = $this->createUser('trainee', 'trainee-a');
        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->patchJson("/api/admin/users/{$trainee->id}/role", ['role' => 'admin'])->assertUnauthorized();
        $this->deleteJson("/api/admin/users/{$trainee->id}")->assertUnauthorized();

        foreach (['trainee', 'accountant'] as $role) {
            $actor = $this->createUser($role, 'actor-'.$role);
            $this->actingAs($actor, 'web');
            $this->getJson('/api/admin/users')->assertForbidden();
            $this->patchJson("/api/admin/users/{$trainee->id}/role", ['role' => 'admin'])->assertForbidden();
            $this->deleteJson("/api/admin/users/{$trainee->id}")->assertForbidden();
        }
        $this->assertDatabaseHas('users', ['id' => $trainee->id, 'role' => 'trainee']);
    }

    public function test_admin_lists_safe_fields_and_changes_roles(): void
    {
        $admin = $this->createUser('admin', 'admin-a');
        $target = $this->createUser('trainee', 'trainee-a');
        $this->actingAs($admin, 'web');
        $response = $this->getJson('/api/admin/users')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $response->assertJsonCount(2, 'data')->assertJsonPath('data.1.username', 'trainee-a');
        $this->assertArrayNotHasKey('password', $response->json('data.0'));
        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => 'accountant'])
            ->assertOk()->assertJsonPath('data.role', 'accountant');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'accountant']);
        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => 'superadmin'])
            ->assertUnprocessable();
        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => 'admin', 'password' => 'injected'])
            ->assertUnprocessable();
    }

    public function test_protects_self_and_last_admin(): void
    {
        $admin = $this->createUser('admin', 'admin-a');
        $this->actingAs($admin, 'web');
        $this->patchJson("/api/admin/users/{$admin->id}/role", ['role' => 'trainee'])->assertConflict();
        $this->deleteJson("/api/admin/users/{$admin->id}")->assertConflict();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
        $other = $this->createUser('admin', 'admin-b');
        $this->patchJson("/api/admin/users/{$other->id}/role", ['role' => 'trainee'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $other->id, 'role' => 'trainee']);
    }

    public function test_deletes_history_free_account_but_preserves_purchases(): void
    {
        $admin = $this->createUser('admin', 'admin-a');
        $target = $this->createUser('trainee', 'trainee-a');
        $this->actingAs($admin, 'web');
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);

        $buyer = $this->createUser('trainee', 'buyer-a');
        $subscription = MembershipSubscription::create([
            'user_id' => $buyer->id, 'plan_id' => 'basic',
            'price_cents' => 50000, 'duration_months' => 1, 'status' => 'pending',
        ])->id;
        $this->deleteJson("/api/admin/users/{$buyer->id}")->assertConflict();
        $this->assertDatabaseHas('users', ['id' => $buyer->id]);
        $this->assertDatabaseHas('membership_subscriptions', ['id' => $subscription, 'user_id' => $buyer->id]);
    }
}
