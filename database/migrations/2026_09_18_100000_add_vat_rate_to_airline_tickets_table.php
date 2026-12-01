<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * VAT charged to the customer on top of the ticket price. Set on the payment
     * screen, and carried onto the invoice line when the ticket is invoiced.
     */
    public function up(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->decimal('vat_rate', 5, 2)->default(0)->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->dropColumn('vat_rate');
        });
    }
};
