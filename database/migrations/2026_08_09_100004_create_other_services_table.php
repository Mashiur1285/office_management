<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('other_services', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();

            // Category drives which extra panel the form shows
            $table->string('service_category', 40)->default('other');
            // student_counseling|manpower|medical_tourism|insurance|attestation|translation|other
            $table->string('service_name');
            $table->text('description')->nullable();

            // Customer
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('passport_number', 50)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->unsignedSmallInteger('no_of_persons')->default(1);

            // Student counseling
            $table->string('institution_name')->nullable();
            $table->string('course_name')->nullable();
            $table->string('study_level', 60)->nullable();     // diploma|bachelor|master|phd|language
            $table->string('intake_session', 60)->nullable();  // e.g. Fall 2026
            $table->string('destination_country', 100)->nullable();
            $table->string('ielts_score', 20)->nullable();
            $table->string('application_id', 100)->nullable();

            // Manpower
            $table->string('employer_name')->nullable();
            $table->string('job_title')->nullable();
            $table->string('job_sector', 100)->nullable();
            $table->string('work_permit_no', 100)->nullable();
            $table->unsignedSmallInteger('contract_duration_months')->nullable();
            $table->string('demand_letter_no', 100)->nullable();
            $table->decimal('monthly_salary', 14, 2)->nullable();

            // Medical tourism
            $table->string('hospital_name')->nullable();
            $table->string('treatment_type', 150)->nullable();
            $table->date('appointment_date')->nullable();

            // Timeline
            $table->date('service_date');
            $table->date('expected_completion_date')->nullable();
            $table->date('completion_date')->nullable();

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

            // Money
            $table->string('currency', 10)->default('BDT');
            $table->decimal('exchange_rate', 12, 4)->default(1);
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
            // inquiry|in_progress|documents_pending|submitted|approved|completed|rejected|cancelled
            $table->string('payment_status', 20)->default('unpaid');

            $table->text('notes')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['service_category', 'status']);
            $table->index('service_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_services');
    }
};
