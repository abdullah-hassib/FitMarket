<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopOrder;
use App\Models\ShopProduct;
use App\Services\ShopCheckout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopController extends Controller
{
    public function products(): JsonResponse
    {
        return response()->json(['data' => ShopProduct::orderBy('id')->get()->map($this->product(...))]);
    }

    public function saveProduct(Request $request, ?int $id = null): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,1000000'],
            'stock' => ['required', 'integer', 'between:0,1000000'],
            'discountPercent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'imageUrl' => ['nullable', 'string', 'max:500', 'regex:~^(?:https?://[^\s]+|/images/[^\s]+)$~i'],
            'expectedStock' => [$id === null ? 'nullable' : 'required', 'integer', 'min:0'],
        ]);

        $product = DB::transaction(function () use ($id, $data): ShopProduct {
            $product = $id === null ? new ShopProduct() : ShopProduct::lockForUpdate()->findOrFail($id);
            if ($id !== null) {
                abort_unless((int) $product->stock === (int) $data['expectedStock'], 409, 'Stock changed. Reload the product before editing.');
            }

            $product->fill([
                'name' => $data['name'], 'category' => $data['category'],
                'price_cents' => (int) round($data['price'] * 100), 'stock' => $data['stock'],
                'discount_bps' => (int) round(($data['discountPercent'] ?? 0) * 100),
                'image_url' => $data['imageUrl'] ?? null, 'description' => $data['description'] ?? null,
            ])->save();

            return $product;
        }, 3);

        return response()->json(['data' => $this->product($product)], $id === null ? 201 : 200);
    }

    public function deleteProduct(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        ShopProduct::findOrFail($id)->delete();

        return response()->json(['message' => 'Product deleted.']);
    }

    public function orders(Request $request): JsonResponse
    {
        return $this->privateResponse($this->ownedOrders($request)->latest()->orderByDesc('id')->get()->map($this->order(...)));
    }

    public function showOrder(Request $request, int $id): JsonResponse
    {
        return $this->privateResponse($this->order($this->ownedOrders($request)->findOrFail($id)));
    }

    public function checkout(Request $request, ShopCheckout $checkout): JsonResponse
    {
        if (array_diff(array_keys($request->all()), ['checkoutKey', 'method', 'items'])) {
            throw ValidationException::withMessages(['request' => 'Unsupported checkout fields.']);
        }
        $data = $request->validate([
            'checkoutKey' => ['required', 'uuid'],
            'method' => ['required', Rule::in(ShopCheckout::METHODS)],
            'items' => ['required', 'array', 'max:50'],
            'items.*' => ['required', 'array:productId,quantity'],
            'items.*.productId' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,1000'],
        ]);
        $order = $checkout->place($request->user(), $data);

        return $this->privateResponse($this->order($order), $order->wasRecentlyCreated ? 201 : 200);
    }

    private function ownedOrders(Request $request): Builder
    {
        return ShopOrder::where('user_id', $request->user()->id);
    }

    private function product(ShopProduct $product): array
    {
        return [
            'id' => $product->id, 'name' => $product->name, 'category' => $product->category,
            'price' => $product->price_cents / 100, 'stock' => (int) $product->stock,
            'discountPercent' => $product->discount_bps / 100, 'description' => $product->description,
            'imageUrl' => $product->image_url,
        ];
    }

    private function order(ShopOrder $order): array
    {
        return [
            'id' => $order->id, 'date' => $order->created_at->toISOString(), 'items' => $order->items,
            'subtotal' => $order->subtotal_cents / 100, 'discountAmount' => $order->discount_cents / 100,
            'total' => $order->total_cents / 100, 'customerId' => $order->user_id,
            'payment' => ['method' => $order->method, 'status' => 'demo-paid',
                'last4' => $order->method === 'test-visa' ? '4242' : '4444'],
        ];
    }

    private function privateResponse(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status)->header('Cache-Control', 'private, no-store');
    }
}
