<?php

use App\Models\Subcategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accounting software classifies each line of an invoice, not the invoice as a
 * whole: an invoice selling a ticket and a visa earns under two heads. The
 * head moves onto the line so the profit and loss can tell them apart.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('invoice_items', 'subcategory')) {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->string('subcategory', 150)->nullable()->after('service_description');
                $table->index('subcategory');
            });
        }

        // Transport had no income head of its own, so its sales had nowhere
        // truthful to land.
        Subcategory::updateOrCreate(
            ['type' => 'income', 'category' => 'travel_tourism', 'name' => 'Transport Service Charge'],
            ['vat_rate' => 15],
        );

        // Lines already invoiced keep earning under the head their invoice named.
        DB::statement('
            UPDATE invoice_items
            JOIN invoices ON invoices.id = invoice_items.invoice_id
            SET invoice_items.subcategory = invoices.service_type
            WHERE invoice_items.subcategory IS NULL
              AND invoices.service_type IS NOT NULL
        ');
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoice_items', 'subcategory')) {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->dropIndex(['subcategory']);
                $table->dropColumn('subcategory');
            });
        }
    }
};
