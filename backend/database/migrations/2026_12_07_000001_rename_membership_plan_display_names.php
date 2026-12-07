<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Preserve stable plan IDs used by subscriptions, invoices and API clients.
        DB::table('membership_plans')->where('id', 'basic')->update(['name' => 'Standard']);
        DB::table('membership_plans')->where('id', 'standard')->update(['name' => 'Premium']);
        DB::table('membership_plans')->where('id', 'premium')->update(['name' => 'Deluxe']);
    }

    public function down(): void
    {
        DB::table('membership_plans')->where('id', 'basic')->update(['name' => 'Basic']);
        DB::table('membership_plans')->where('id', 'standard')->update(['name' => 'Standard']);
        DB::table('membership_plans')->where('id', 'premium')->update(['name' => 'Premium']);
    }
};
