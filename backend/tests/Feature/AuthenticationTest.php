<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_bootstrap_sets_the_display_preference_without_overwriting_it(): void
    {
        $this->getJson('/api/session')->assertOk()->assertPlainCookie('fitmarket_compact_view', '0');
        $this->withUnencryptedCookie('fitmarket_compact_view', '1')
            ->get('/api/session')->assertOk()->assertCookieMissing('fitmarket_compact_view');
    }

    private const ACCOUNT = [
        'username' => 'new-trainee',
        'name' => 'New Trainee',
        'email' => 'trainee@example.test',
        'password' => 'fictional-test-password',
    ];

    public function test_registration_hashes_password_and_returns_only_safe_user_fields(): void
    {
        $response = $this->postJson('/api/register', self::ACCOUNT)->assertCreated();
        $user = User::where('username', self::ACCOUNT['username'])->firstOrFail();

        $response->assertExactJson(['user' => $user->only(['id', 'username', 'name', 'email', 'role'])]);
        $this->assertSame('trainee', $user->role);
        $this->assertNotSame(self::ACCOUNT['password'], $user->password);
        $this->assertTrue(Hash::check(self::ACCOUNT['password'], $user->password));
        $this->assertGuest('web');
    }

    public function test_registration_validates_fields_and_bcrypt_byte_length(): void
    {
        $this->postJson('/api/register', [
            'username' => 'spaces here',
            'email' => 'invalid',
            'password' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'name', 'email', 'password']);

        $this->postJson('/api/register', [...self::ACCOUNT, 'password' => str_repeat('é', 40)])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_usernames_and_emails(): void
    {
        User::create(self::ACCOUNT);

        $this->postJson('/api/register', [...self::ACCOUNT, 'email' => 'other@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->postJson('/api/register', [...self::ACCOUNT, 'username' => 'other-trainee'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public static function privilegedRoles(): array
    {
        return [['admin'], ['accountant']];
    }

    #[DataProvider('privilegedRoles')]
    public function test_public_registration_ignores_privileged_roles(string $role): void
    {
        $this->postJson('/api/register', [...self::ACCOUNT, 'role' => $role])
            ->assertCreated()->assertJsonPath('user.role', 'trainee');
        $this->assertDatabaseHas('users', ['username' => self::ACCOUNT['username'], 'role' => 'trainee']);
    }

    public function test_login_rejects_invalid_credentials_without_disclosing_account_existence(): void
    {
        User::create(self::ACCOUNT);

        foreach (['new-trainee', 'unknown-user'] as $username) {
            $this->postJson('/api/session', ['username' => $username, 'password' => 'wrong'])
                ->assertUnauthorized()->assertExactJson(['message' => 'Invalid username or password.']);
        }

        $this->postJson('/api/session')->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'password']);
        $this->assertGuest('web');
    }

    public function test_login_rotates_session_and_logout_invalidates_it(): void
    {
        $user = User::create(self::ACCOUNT)->refresh();
        $representation = ['user' => $user->only(['id', 'username', 'name', 'email', 'role'])];
        $this->getJson('/api/session')->assertOk()->assertExactJson(['user' => null]);
        $guestId = session()->getId();

        $login = $this->postJson('/api/session', [
            'username' => $user->username,
            'password' => self::ACCOUNT['password'],
        ])->assertOk()->assertExactJson($representation);
        $this->assertAuthenticatedAs($user, 'web');
        $sessionId = session()->getId();
        $csrfToken = session()->token();
        $this->assertNotSame($guestId, $sessionId);

        $cookie = $login->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        app('auth')->forgetGuards();
        $this->getJson('/api/session')->assertOk()->assertExactJson($representation);

        $this->deleteJson('/api/session')->assertOk()->assertExactJson(['message' => 'Signed out.']);
        $this->assertGuest('web');
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrfToken, session()->token());
        app('auth')->forgetGuards();
        $this->getJson('/api/session')->assertOk()->assertExactJson(['user' => null]);
    }

    public function test_protected_finance_and_payroll_routes_require_authentication_and_roles(): void
    {
        foreach (['/api/finance/summary', '/api/payroll'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }

        $this->actingAs(User::create(self::ACCOUNT), 'web');
        foreach (['/api/finance/summary', '/api/payroll'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }

    public function test_session_and_registration_writes_require_csrf_even_without_an_origin_header(): void
    {
        // Laravel normally bypasses CSRF verification in feature tests.
        $this->app->bind(ValidateCsrfToken::class, AuthenticationCsrfMiddleware::class);

        $this->postJson('/api/register', self::ACCOUNT)->assertStatus(419);
        $this->postJson('/api/session')->assertStatus(419);
        $this->deleteJson('/api/session')->assertStatus(419);
        $this->assertDatabaseCount('users', 0);

        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->postJson('/api/register', self::ACCOUNT, ['X-CSRF-TOKEN' => session()->token()])
            ->assertCreated();
    }

    public function test_login_throttles_repeated_attempts_for_the_same_account_and_ip(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/session', ['username' => 'new-trainee', 'password' => 'wrong'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/session', ['username' => 'NEW-TRAINEE', 'password' => 'wrong'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
        $this->postJson('/api/session', ['username' => 'another-trainee', 'password' => 'wrong'])
            ->assertUnauthorized();
    }
}

class AuthenticationCsrfMiddleware extends ValidateCsrfToken
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
