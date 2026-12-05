<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Services\FinanceEvents;
class FinanceTest extends TestCase
{
  use RefreshDatabase;
  private function user($role = 'accountant')
  {
    return User::create([
      'name' => 'Test',
      'username' => uniqid('test'),
      'email' => uniqid() . '@fitmarket.test',
      'password' => 'fictional-test-password',
      'role' => $role,
    ]);
  }
  private function entry($overrides = [])
  {
    return array_replace(
      [
        'department' => 'Events',
        'type' => 'expense',
        'amount' => '10.20',
        'date' => '2026-12-01',
        'description' => 'Venue hire',
        'category' => 'event',
      ],
      $overrides,
    );
  }
  public function test_guests_and_trainees_cannot_read_or_write(): void
  {
    $this->getJson('/api/finance/summary')->assertUnauthorized();
    $this->postJson('/api/finance/entries', $this->entry())->assertUnauthorized();
    $this->actingAs($this->user('trainee'));
    $this->getJson('/api/finance/entries')->assertForbidden();
    $this->postJson('/api/finance/entries', $this->entry())->assertForbidden();
  }
  public function test_manual_crud_persists_and_summary_uses_correct_cents(): void
  {
    $this->actingAs($this->user());
    $id = $this->postJson('/api/finance/entries', $this->entry())->assertCreated()->json('data.id');
    $this->getJson('/api/finance/entries/' . $id)
      ->assertOk()
      ->assertJsonPath('data.amount', 10.2);
    $this->getJson('/api/finance/summary?month=2026-12&department=Events')->assertJsonPath(
      'totals.balance',
      -10.2,
    );
    $this->putJson('/api/finance/entries/' . $id, $this->entry(['amount' => '0.30']))->assertOk();
    $this->assertDatabaseCount('budget_entries', 1);
    $this->getJson('/api/finance/summary')->assertJsonPath('totals.expenses', 0.3);
    $this->deleteJson('/api/finance/entries/' . $id)->assertOk();
    $this->getJson('/api/finance/entries/' . $id)->assertNotFound();
  }
  public function test_validation_and_filters(): void
  {
    $this->actingAs($this->user('admin'));
    foreach (
      [
        ['amount' => 0],
        ['amount' => '1.234'],
        ['date' => '2026-02-30'],
        ['description' => ' '],
        ['source' => 'order'],
        ['department' => 'Shop', 'type' => 'income'],
      ]
      as $bad
    ) {
      $this->postJson('/api/finance/entries', $this->entry($bad))->assertUnprocessable();
    }
    $this->postJson('/api/finance/entries', $this->entry())->assertCreated();
    $this->getJson('/api/finance/summary?from=2026-12-02')->assertJsonPath('totals.balance', 0);
    $this->getJson('/api/finance/summary?to=2026-12-01')
      ->assertOk()
      ->assertJsonPath('totals.balance', -10.2);
    $this->getJson('/api/finance/summary?from=2026-12-02&to=2026-12-01')->assertUnprocessable();
    $this->getJson('/api/finance/summary?month=2026-13')->assertUnprocessable();
  }
  public function test_events_are_idempotent_refunds_have_correct_sign_and_automatic_rows_are_locked(): void
  {
    $service = app(FinanceEvents::class);
    $payment = [
      'source' => 'order',
      'sourceId' => 'order-1',
      'kind' => 'payment',
      'amount' => '100.00',
      'date' => '2026-12-01',
    ];
    $a = $service->record($payment);
    $b = $service->record($payment);
    $this->assertSame($a->id, $b->id);
    $service->record([
      'source' => 'order',
      'sourceId' => 'refund-1',
      'originalId' => 'order-1',
      'kind' => 'refund',
      'amount' => '25.00',
      'date' => '2026-12-02',
    ]);
    $service->record([
      'source' => 'membership',
      'sourceId' => 'invoice-1',
      'kind' => 'payment',
      'amount' => '50.00',
      'date' => '2026-12-01',
    ]);
    $service->record([
      'source' => 'payroll',
      'sourceId' => 'run-1:staff-1',
      'kind' => 'payroll',
      'department' => 'Training',
      'amount' => '20.00',
      'date' => '2026-12-01',
    ]);
    $this->actingAs($this->user());
    $this->getJson('/api/finance/summary')->assertJsonPath('totals.balance', 105);
    $this->putJson('/api/finance/entries/' . $a->id, $this->entry())->assertStatus(409);
    $this->deleteJson('/api/finance/entries/' . $a->id)->assertStatus(409);
    $this->assertDatabaseCount('budget_entries', 4);
  }
  public function test_conflicting_retry_is_rejected(): void
  {
    $service = app(FinanceEvents::class);
    $event = [
      'source' => 'order',
      'sourceId' => '1',
      'kind' => 'payment',
      'amount' => '100',
      'date' => '2026-12-01',
    ];
    $service->record($event);
    $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $service->record([...$event, 'amount' => '200']);
  }
  public function test_over_refund_is_rejected(): void
  {
    $service = app(FinanceEvents::class);
    $service->record([
      'source' => 'membership',
      'sourceId' => '1',
      'kind' => 'payment',
      'amount' => '10',
      'date' => '2026-12-01',
    ]);
    $this->expectException(\Illuminate\Validation\ValidationException::class);
    $service->record([
      'source' => 'membership',
      'sourceId' => 'r1',
      'originalId' => '1',
      'kind' => 'refund',
      'amount' => '11',
      'date' => '2026-12-01',
    ]);
  }
  public function test_summary_includes_all_pages(): void
  {
    $this->actingAs($this->user());
    for ($i = 0; $i < 51; $i++) {
      $this->postJson('/api/finance/entries', $this->entry(['amount' => '1']))->assertCreated();
    }
    $this->getJson('/api/finance/entries')
      ->assertJsonCount(50, 'data')
      ->assertJsonPath('total', 51);
    $this->getJson('/api/finance/summary')->assertJsonPath('totals.expenses', 51);
  }
  public function test_real_session_login_and_logout(): void
  {
    if (!collect(app('router')->getRoutes()->getRoutes())->contains(
      fn ($route) => $route->uri() === 'api/session' && in_array('POST', $route->methods(), true),
    )) {
      $this->markTestSkipped('The shared session endpoints are scheduled for Part 2.');
    }

    $u = $this->user();
    $this->postJson('/api/session', [
      'username' => $u->username,
      'password' => 'wrong',
    ])->assertUnauthorized();
    $this->postJson('/api/session', [
      'username' => $u->username,
      'password' => 'fictional-test-password',
    ])->assertOk();
    $this->getJson('/api/finance/summary')->assertOk();
    $this->deleteJson('/api/session')->assertOk();
    $this->assertGuest('web');
    // Discard the test kernel's cached Sanctum user, as a fresh HTTP request would.
    app('auth')->forgetGuards();
    $this->getJson('/api/finance/summary')->assertUnauthorized();
    $this->getJson('/api/session')->assertJsonPath('user', null);
  }
}
