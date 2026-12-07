<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shop_products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('stock');
            $table->unsignedSmallInteger('discount_bps')->default(0);
            $table->string('image_url', 500)->nullable();
            $table->text('description')->nullable();
        });

        DB::table('shop_products')->insert([
            ['id' => 1, 'name' => 'Adjustable Dumbbell', 'category' => 'Equipment', 'price_cents' => 250000, 'stock' => 10, 'image_url' => '/images/products/dumbbells.jpg', 'description' => 'Adjustable weights for home and gym workouts.'],
            ['id' => 2, 'name' => 'Gym Training Shirt', 'category' => 'Sportswear', 'price_cents' => 65000, 'stock' => 20, 'image_url' => '/images/products/training-shirt.webp', 'description' => 'Lightweight, breathable training shirt.'],
            ['id' => 3, 'name' => 'Whey Protein', 'category' => 'Supplements', 'price_cents' => 220000, 'stock' => 5, 'image_url' => '/images/products/whey-protein.jpg', 'description' => 'Whey protein supplement.'],
            ['id' => 4, 'name' => 'Strength Training Plan', 'category' => 'Training Plans', 'price_cents' => 90000, 'stock' => 0, 'image_url' => null, 'description' => 'A structured program for strength and consistent workouts.'],
        ]);

        Schema::create('shop_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('checkout_key');
            $table->string('request_hash', 64);
            $table->json('items');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('discount_cents');
            $table->unsignedBigInteger('total_cents');
            $table->string('method', 24);
            $table->timestamps();
            $table->unique(['user_id', 'checkout_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_orders');
        Schema::dropIfExists('shop_products');
    }
};
