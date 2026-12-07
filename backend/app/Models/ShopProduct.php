<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopProduct extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'category', 'price_cents', 'stock', 'discount_bps', 'image_url', 'description'];
}
