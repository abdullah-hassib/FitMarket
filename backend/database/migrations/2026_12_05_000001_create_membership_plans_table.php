<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table): void {
            $table->string('id', 32)->primary();
            $table->string('name');
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_months');
            $table->json('benefits');
        });

        // Reference data is installed once with the table. Plan slugs are unique keys.
        DB::table('membership_plans')->insert([
            [
                'id' => 'basic', 'name' => 'Basic', 'price_cents' => 50000, 'duration_months' => 1,
                'benefits' => json_encode(['Gym access', 'Basic equipment'], JSON_THROW_ON_ERROR),
            ],
            [
                'id' => 'standard', 'name' => 'Standard', 'price_cents' => 120000, 'duration_months' => 3,
                'benefits' => json_encode(['Gym access', 'Group classes', 'Fitness assessment'], JSON_THROW_ON_ERROR),
            ],
            [
                'id' => 'premium', 'name' => 'Premium', 'price_cents' => 400000, 'duration_months' => 12,
                'benefits' => json_encode(['Full gym access', 'Group classes', 'Personal training sessions', 'Fitness assessment'], JSON_THROW_ON_ERROR),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_plans');
    }
};
