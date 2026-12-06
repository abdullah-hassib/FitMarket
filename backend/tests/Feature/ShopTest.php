<?php

namespace Tests\Feature;

use App\Models\ShopProduct;
use App\Models\User;
use App\Services\FinanceEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_prices_and_stock_are_authoritative_and_finance_posts_once(): void
    {
        $this->getJson('/api/shop/products')->assertOk()->assertJsonCount(4, 'data');
        $this->postJson('/api/shop/orders', $this->cart())->assertUnauthorized();
        $this->signIn();
        ShopProduct::findOrFail(1)->update(['discount_bps' => 1000]);
        $cart = $this->cart();
        $id = $this->postJson('/api/shop/orders', $cart)->assertCreated()
            ->assertJsonPath('data.total', 4500)->json('data.id');
        $this->postJson('/api/shop/orders', $cart)->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson('/api/shop/orders', [...$cart, 'method' => 'test-mastercard'])->assertConflict();
        $this->assertDatabaseHas('shop_products', ['id' => 1, 'stock' => 8]);
        $this->assertDatabaseHas('budget_entries', ['source' => 'order', 'source_id' => (string) $id, 'amount_cents' => 450000]);
        $this->assertDatabaseCount('budget_entries', 1);
        $this->getJson("/api/shop/orders/$id")->assertOk();

        $this->signIn();
        $this->getJson('/api/shop/orders')->assertJsonCount(0, 'data');
        $this->getJson("/api/shop/orders/$id")->assertNotFound();
        $this->signIn('accountant');
        $this->getJson('/api/finance/summary?department=Shop')->assertOk()->assertJsonPath('totals.income', 4500);
    }

    public function test_rejected_checkout_and_finance_failure_do_not_change_stock(): void
    {
        $this->signIn();
        $cart = $this->cart();
        $this->postJson('/api/shop/orders', [...$cart, 'total' => 1])->assertUnprocessable();
        $this->postJson('/api/shop/orders', [...$cart, 'method' => 'test-declined'])->assertUnprocessable();
        $this->postJson('/api/shop/orders', [...$cart, 'items' => [...$cart['items'], ['productId' => 4, 'quantity' => 1]]])
            ->assertConflict();
        $this->mock(FinanceEvents::class)->shouldReceive('record')->once()->andThrow(new \RuntimeException('ledger unavailable'));
        $this->postJson('/api/shop/orders', $cart)->assertServerError();
        $this->assertDatabaseHas('shop_products', ['id' => 1, 'stock' => 10]);
        $this->assertDatabaseCount('shop_orders', 0);
        $this->assertDatabaseCount('budget_entries', 0);
    }

    public function test_only_admins_can_manage_inventory_and_stale_stock_is_rejected(): void
    {
        $data = ['name' => 'Gloves', 'category' => 'Equipment', 'price' => 100.25, 'stock' => 3];
        $this->signIn('accountant');
        $this->postJson('/api/shop/products', $data)->assertForbidden();
        $this->signIn('admin');
        $id = $this->postJson('/api/shop/products', $data)->assertCreated()->json('data.id');
        $this->putJson("/api/shop/products/$id", [...$data, 'expectedStock' => 4])->assertConflict();
        $this->putJson("/api/shop/products/$id", [...$data, 'expectedStock' => 3, 'stock' => 8])
            ->assertOk()->assertJsonPath('data.stock', 8);
        $this->deleteJson("/api/shop/products/$id")->assertOk();
    }

    private function cart(): array
    {
        return ['checkoutKey' => (string) Str::uuid(), 'items' => [['productId' => 1, 'quantity' => 2]], 'method' => 'test-visa'];
    }

    public function test_free_order_posts_no_income_and_deleting_product_preserves_receipt(): void
    {
        $this->signIn();
        $buyer = auth('web')->user();
        ShopProduct::findOrFail(1)->update(['discount_bps' => 10000]);
        $order = $this->postJson('/api/shop/orders', $this->cart())->assertCreated()
            ->assertJsonPath('data.total', 0)->json('data.id');
        $this->assertDatabaseCount('budget_entries', 0);
        $this->signIn('admin');
        $this->deleteJson('/api/shop/products/1')->assertOk();
        app('auth')->forgetGuards();
        $this->actingAs($buyer, 'web');
        $this->getJson("/api/shop/orders/$order")->assertOk()
            ->assertJsonPath('data.items.0.productName', 'Adjustable Dumbbell');
    }

    private function signIn(string $role = 'trainee'): void
    {
        $name = 'shop-'.Str::uuid();
        $user = User::create(['username' => $name, 'name' => $name, 'email' => "$name@example.test",
            'password' => 'fictional-password', 'role' => $role]);
        app('auth')->forgetGuards();
        $this->actingAs($user, 'web');
    }
}
