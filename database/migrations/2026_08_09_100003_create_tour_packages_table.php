<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_packages', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();

            // Lead traveller
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('lead_traveller_name');
            $table->string('lead_traveller_phone', 30)->nullable();
            $table->string('lead_traveller_email')->nullable();
            $table->text('lead_traveller_address')->nullable();
            $table->string('passport_number', 50)->nullable();

            // Package
            $table->string('package_name');
            $table->string('package_code', 60)->nullable();
            $table->string('package_type', 40)->default('group_tour');
            // umrah|hajj|group_tour|fit|honeymoon|corporate|student_tour|pilgrimage|adventure|cruise|other
            $table->string('destination_country', 100);
            $table->string('destination_cities')->nullable();
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->unsignedSmallInteger('duration_days')->default(1);
            $table->unsignedSmallInteger('duration_nights')->default(0);

            // Pax
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            $table->unsignedSmallInteger('infants')->default(0);
            $table->json('travellers')->nullable(); // [{name, passport_number, date_of_birth, room_type}]

            // Content
            $table->json('itinerary')->nullable();  // [{day, title, description}]
            $table->text('inclusions')->nullable();
            $table->text('exclusions')->nullable();
            $table->string('hotel_details')->nullable();
            $table->string('room_type', 100)->nullable();
            $table->string('meal_plan', 20)->nullable();
            $table->string('transport_details')->nullable();
            $table->boolean('visa_included')->default(false);
            $table->boolean('air_ticket_included')->default(false);
            $table->boolean('insurance_included')->default(false);
            $table->string('tour_guide_name')->nullable();
            $table->string('tour_guide_phone', 30)->nullable();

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

            // Money — per pax driven
            $table->string('currency', 10)->default('BDT');
            $table->decimal('exchange_rate', 12, 4)->default(1);
            $table->decimal('cost_per_pax', 14, 2)->default(0);
            $table->decimal('price_per_pax', 14, 2)->default(0);
            $table->decimal('purchase_price', 14, 2)->default(0);
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('additional_charge', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->string('refund_status', 20)->nullable();
            $table->boolean('paid_to_supplier')->default(false);
            $table->date('supplier_paid_at')->nullable();

            // Workflow
            $table->string('status', 30)->default('inquiry');
            // inquiry|quoted|confirmed|in_progress|completed|cancelled
            $table->string('payment_status', 20)->default('unpaid');

            $table->text('notes')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'departure_date']);
            $table->index('package_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_packages');
    }
};
