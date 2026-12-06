<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
  public function up(): void
  {
    Schema::create('departments', function (Blueprint $t) {
      $t->id();
      $t->string('name')->unique();
      $t->timestamps();
    });
    foreach (['Training', 'Shop', 'Events'] as $name) {
      DB::table('departments')->insert([
        'name' => $name,
        'created_at' => now(),
        'updated_at' => now(),
      ]);
    }
    Schema::create('budget_entries', function (Blueprint $t) {
      $t->id();
      $t->foreignId('department_id')->constrained()->restrictOnDelete();
      $t->unsignedBigInteger('amount_cents');
      $t->string('type', 10);
      $t->string('category', 40);
      $t->string('source', 20)->default('manual');
      $t->string('source_id', 120)->nullable();
      $t->string('payload_hash', 64)->nullable();
      $t->foreignId('reverses_id')->nullable()->constrained('budget_entries')->restrictOnDelete();
      $t->date('date');
      $t->string('description', 160);
      $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $t->timestamps();
      $t->unique(['source', 'source_id']);
      $t->index(['department_id', 'date']);
      $t->index('date');
    });
  }
  public function down(): void
  {
    Schema::dropIfExists('budget_entries');
    Schema::dropIfExists('departments');
  }
};
