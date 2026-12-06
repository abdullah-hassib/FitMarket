<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopOrder extends Model
{
    protected $fillable = ['user_id', 'checkout_key', 'request_hash', 'items', 'subtotal_cents', 'discount_cents', 'total_cents', 'method'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }
}
