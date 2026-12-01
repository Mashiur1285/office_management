<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();

            // Guest
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('guest_name');
            $table->string('guest_phone', 30)->nullable();
            $table->string('guest_email')->nullable();
            $table->string('passport_number', 50)->nullable();
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            $table->json('additional_guests')->nullable(); // [{name, passport_number}]

            // Hotel
            $table->string('hotel_name');
            $table->text('hotel_address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->unsignedTinyInteger('star_rating')->nullable();
            $table->string('confirmation_no', 100)->nullable();
            $table->string('booking_source', 50)->default('agent'); // direct|agent|ota|corporate
            $table->string('booking_type', 30)->default('tourism'); // tourism|medical|umrah|hajj|corporate|student

            // Stay
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedSmallInteger('nights')->default(1);
            $table->string('room_type', 100)->nullable(); // single|double|twin|triple|quad|suite
            $table->unsignedSmallInteger('no_of_rooms')->default(1);
            $table->string('meal_plan', 20)->default('RO'); // RO|BB|HB|FB|AI
            $table->text('special_request')->nullable();

            // Sourcing
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('supplier_phone', 30)->nullable();
            $table->string('contact_type', 20)->default('self');

            // Referral
            $table->string('referrer_name')->nullable();
            $table->string('referrer_phone', 30)->nullable();
            $table->decimal('referrer_commission', 12, 2)->default(0);
            $table->string('referrer_commission_status', 20)->default('pending');
            $table->string('referrer_disbursement_method', 50)->nullable();
            $table->date('referrer_paid_at')->nullable();

            // Money — rate driven (per room per night)
            $table->string('currency', 10)->default('BDT');
            $table->decimal('exchange_rate', 12, 4)->default(1);
            $table->decimal('cost_per_night', 14, 2)->default(0);    // purchase / agent price
            $table->decimal('rate_per_night', 14, 2)->default(0);    // selling price
            $table->decimal('purchase_price', 14, 2)->default(0);    // cost_per_night * rooms * nights
            $table->decimal('selling_price', 14, 2)->default(0);     // rate_per_night * rooms * nights
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('additional_charge', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->string('refund_status', 20)->nullable();
            $table->boolean('paid_to_supplier')->default(false);
            $table->date('supplier_paid_at')->nullable();

            // Policy
            $table->date('free_cancellation_until')->nullable();
            $table->text('cancellation_policy')->nullable();

            // Workflow
            $table->string('status', 30)->default('pending');
            // pending|confirmed|checked_in|checked_out|cancelled|no_show
            $table->string('payment_status', 20)->default('unpaid');

            $table->text('notes')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'check_in']);
            $table->index('hotel_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
    }
};
