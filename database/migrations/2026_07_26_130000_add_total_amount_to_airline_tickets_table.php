<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->decimal('total_amount', 12, 2)->nullable()->after('purchase_date');
        });
    }

    public function down(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->dropColumn('total_amount');
        });
    }
};
