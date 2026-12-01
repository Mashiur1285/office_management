<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The other half of the books: money owed to, and paid to, the airlines,
     * hotels and agents a booking was bought from.
     *
     * Cost of sales already records what a booking cost. This records what has
     * actually been handed over, so the agency can answer "how much do I owe
     * my suppliers right now?".
     */
    public function up(): void
    {
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();

            // The booking this payment settles.
            $table->morphs('payable');

            $table->string('supplier_name')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 50)->nullable();
            $table->date('payment_date');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('payment_date');
            $table->index('supplier_name');
        });

        // Air tickets record a cost but never said who it was bought from.
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->string('supplier_name')->nullable()->after('cost_amount');
            $table->string('supplier_phone', 30)->nullable()->after('supplier_name');
        });
    }

    public function down(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->dropColumn(['supplier_name', 'supplier_phone']);
        });

        Schema::dropIfExists('supplier_payments');
    }
};
