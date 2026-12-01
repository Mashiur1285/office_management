<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An issued invoice is never edited or deleted to reduce it. A credit note
     * records what was given back — in full or line by line — and leaves the
     * original invoice as the document that was sent to the customer.
     */
    public function up(): void
    {
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('credit_note_no')->unique();
            $table->unsignedSmallInteger('credit_note_year');
            $table->unsignedInteger('sequence');
            $table->date('credit_date');

            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained();

            $table->text('reason')->nullable();

            // Selected less what the agency keeps: the customer's entitlement.
            $table->decimal('selected_amount', 12, 2)->default(0);
            $table->decimal('charge_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            // Cash actually returned so far; may lag the credit.
            $table->decimal('refunded_amount', 12, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['credit_note_year', 'sequence']);
        });

        Schema::create('credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained()->nullOnDelete();

            // The booking this line billed, so it can be cancelled and its
            // supplier cost reversed.
            $table->nullableMorphs('source');

            $table->string('description');
            $table->decimal('line_amount', 12, 2)->default(0);
            $table->decimal('charge_amount', 12, 2)->default(0);
            $table->decimal('credit_amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('credited_amount', 12, 2)->default(0)->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('credited_amount');
        });

        Schema::dropIfExists('credit_note_items');
        Schema::dropIfExists('credit_notes');
    }
};
