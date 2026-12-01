<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();

            // Passenger
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('passenger_name');
            $table->string('passenger_phone', 30)->nullable();
            $table->string('passenger_email')->nullable();
            $table->unsignedSmallInteger('no_of_passengers')->default(1);
            $table->unsignedSmallInteger('luggage_count')->nullable();

            // Service
            $table->string('service_type', 40)->default('airport_pickup');
            // airport_pickup|airport_drop|city_tour|intercity|hourly|daily|ziyarah|shuttle|other
            $table->string('transport_type', 40)->default('car');
            // car|microbus|van|minibus|bus|coach|suv|train|ferry|private_jet|other
            $table->string('vehicle_model', 100)->nullable();
            $table->string('vehicle_number', 50)->nullable();
            $table->unsignedSmallInteger('no_of_vehicles')->default(1);
            $table->unsignedSmallInteger('no_of_days')->default(1);
            $table->boolean('with_driver')->default(true);
            $table->boolean('fuel_included')->default(true);
            $table->string('driver_name')->nullable();
            $table->string('driver_phone', 30)->nullable();

            // Route
            $table->string('pickup_location');
            $table->string('dropoff_location')->nullable();
            $table->date('pickup_date');
            $table->string('pickup_time', 10)->nullable();
            $table->date('return_date')->nullable();
            $table->string('return_time', 10)->nullable();
            $table->string('flight_number', 20)->nullable(); // for airport transfers
            $table->text('route_notes')->nullable();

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

            // Money — per vehicle per day
            $table->string('currency', 10)->default('BDT');
            $table->decimal('exchange_rate', 12, 4)->default(1);
            $table->decimal('cost_per_day', 14, 2)->default(0);
            $table->decimal('rate_per_day', 14, 2)->default(0);
            $table->decimal('purchase_price', 14, 2)->default(0);
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('additional_charge', 14, 2)->default(0); // waiting / toll / parking
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->string('refund_status', 20)->nullable();
            $table->boolean('paid_to_supplier')->default(false);
            $table->date('supplier_paid_at')->nullable();

            // Workflow
            $table->string('status', 30)->default('pending');
            // pending|confirmed|dispatched|ongoing|completed|cancelled|no_show
            $table->string('payment_status', 20)->default('unpaid');

            $table->text('notes')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'pickup_date']);
            $table->index('service_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_bookings');
    }
};
