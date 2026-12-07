<?php

namespace App\Services;

use App\Models\ShopOrder;
use App\Models\ShopProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShopCheckout
{
    public const METHODS = ['test-visa', 'test-mastercard', 'test-declined'];

    public function __construct(private readonly FinanceEvents $finance)
    {
    }

    public function place(User $user, array $data): ShopOrder
    {
        $quantities = array_map('intval', array_column($data['items'], 'quantity', 'productId'));
        ksort($quantities);
        $hash = hash('sha256', json_encode([$quantities, $data['method']], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($user, $data, $quantities, $hash): ShopOrder {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $existing = ShopOrder::where('user_id', $user->id)->where('checkout_key', $data['checkoutKey'])
                ->lockForUpdate()->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Checkout key already used for different items or method.');

                return $existing;
            }

            abort_if($data['method'] === 'test-declined', 422, 'The simulated payment was declined.');
            $items = [];
            $subtotal = $discount = 0;
            foreach ($quantities as $id => $quantity) {
                $product = ShopProduct::lockForUpdate()->find($id);
                abort_if(!$product || $product->stock < $quantity, 409, 'A product is no longer available in that quantity.');
                $line = $product->price_cents * $quantity;
                $subtotal += $line;
                $discount += intdiv($line * $product->discount_bps + 5000, 10000);
                $items[] = ['productId' => $product->id, 'productName' => $product->name,
                    'quantity' => (int) $quantity, 'unitPrice' => $product->price_cents / 100];
                $product->decrement('stock', $quantity);
            }

            $total = $subtotal - $discount;
            abort_if($total > 10000000000, 422, 'The order exceeds the demo checkout limit.');
            $order = ShopOrder::create([
                'user_id' => $user->id, 'checkout_key' => $data['checkoutKey'], 'request_hash' => $hash,
                'items' => $items, 'subtotal_cents' => $subtotal, 'discount_cents' => $discount,
                'total_cents' => $total, 'method' => $data['method'],
            ]);

            if ($total > 0) {
                $this->finance->record([
                    'source' => 'order', 'kind' => 'payment', 'sourceId' => (string) $order->id,
                    'amount' => sprintf('%d.%02d', intdiv($total, 100), $total % 100),
                    'date' => $order->created_at->toDateString(),
                ]);
            }

            return $order;
        }, 3);
    }
}
