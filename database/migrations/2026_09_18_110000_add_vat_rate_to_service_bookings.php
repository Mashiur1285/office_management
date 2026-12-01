<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'visa_applications',
        'hotel_bookings',
        'transport_bookings',
        'tour_packages',
        'other_services',
    ];

    /**
     * VAT charged to the customer on top of the booking price, the same way an
     * air ticket carries it. Set on the payment screen, carried to the invoice.
     */
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->decimal('vat_rate', 5, 2)->default(0)->after('total_amount');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('vat_rate');
            });
        }
    }
};
