<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('membership_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->unique()->constrained('membership_subscriptions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('status', 16)->default('unpaid');
            $table->timestamps();
        });

        Schema::create('membership_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->unique()->constrained('membership_invoices')->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('method', 16);
            $table->timestamps();
        });

        Schema::create('membership_refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->unique()->constrained('membership_payments')->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_refunds');
        Schema::dropIfExists('membership_payments');
        Schema::dropIfExists('membership_invoices');
    }
};
