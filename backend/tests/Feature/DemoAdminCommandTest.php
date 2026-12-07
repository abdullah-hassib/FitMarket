<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_and_resets_admin_credentials_for_real_session_login(): void
    {
        $first = 'fictional-first-password';
        $second = 'fictional-second-password';

        $this->setupDemoAdmin($first)->expectsOutput('Created finance-admin. Laravel verified the credentials.')->assertSuccessful();
        $id = User::where('username', 'finance-admin')->sole()->id;
        $this->setupDemoAdmin($second)->expectsOutput('Reset finance-admin. Laravel verified the credentials.')->assertSuccessful();

        $user = User::where('username', 'finance-admin')->sole();
        $this->assertSame($id, $user->id);
        $this->assertTrue(Hash::check($second, $user->password));
        $this->assertFalse(Hash::check($first, $user->password));

        $this->postJson('/api/session', ['username' => 'finance-admin', 'password' => $first])->assertUnauthorized();
        $this->postJson('/api/session', ['username' => 'finance-admin', 'password' => $second])
            ->assertOk()->assertJsonPath('user.role', 'admin')->assertJsonMissingPath('user.password');
        $this->getJson('/api/finance/summary')->assertOk();
    }

    public function test_command_refuses_to_modify_an_account_using_the_reserved_username(): void
    {
        $existing = User::create([
            'username' => 'finance-admin',
            'name' => 'Existing Account',
            'email' => 'existing@example.test',
            'role' => 'trainee',
            'password' => 'fictional-existing-password',
        ]);

        $this->setupDemoAdmin('fictional-new-password')
            ->expectsOutput('The reserved username belongs to another account. No changes were made.')
            ->assertFailed();
        $this->assertSame('trainee', $existing->fresh()->role);
        $this->assertTrue(Hash::check('fictional-existing-password', $existing->fresh()->password));
    }

    public function test_command_refuses_to_run_in_production_even_with_a_local_connection(): void
    {
        $this->app->instance('env', 'production');

        $this->artisan('fitmarket:demo-admin')
            ->expectsOutput('Demo admin setup is restricted to the local FitMarket development or test database.')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_mismatched_passwords_leave_the_database_unchanged(): void
    {
        $this->artisan('fitmarket:demo-admin')
            ->expectsQuestion('Choose a fictional demo password', 'fictional-first-password')
            ->expectsQuestion('Repeat the fictional demo password', 'fictional-second-password')
            ->expectsOutput('The passwords did not match.')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    private function setupDemoAdmin(string $password): \Illuminate\Testing\PendingCommand
    {
        return $this->artisan('fitmarket:demo-admin')
            ->expectsQuestion('Choose a fictional demo password', $password)
            ->expectsQuestion('Repeat the fictional demo password', $password);
    }
}
