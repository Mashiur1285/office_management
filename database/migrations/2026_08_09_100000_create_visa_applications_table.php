<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visa_applications', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();

            // Applicant
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('applicant_name');
            $table->string('applicant_phone', 30)->nullable();
            $table->string('applicant_email')->nullable();
            $table->text('applicant_address')->nullable();
            $table->string('passport_number', 50)->nullable();
            $table->date('passport_expiry')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 100)->default('Bangladeshi');
            $table->unsignedTinyInteger('no_of_applicants')->default(1);
            $table->json('additional_applicants')->nullable(); // [{name, passport_number, date_of_birth}]

            // Visa detail
            $table->string('destination_country', 100);
            $table->string('visa_type', 50)->default('tourist'); // tourist|business|student|medical|work|umrah|hajj|conference|transit|family|other
            $table->string('entry_type', 20)->default('single'); // single|double|multiple
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->string('embassy_name', 150)->nullable();
            $table->string('processing_center', 150)->nullable(); // VFS / BLS etc.
            $table->string('processing_type', 20)->default('normal'); // normal|express|super_express

            // Timeline
            $table->date('application_date');
            $table->date('appointment_date')->nullable();
            $table->string('appointment_time', 10)->nullable();
            $table->date('submission_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->date('decision_date')->nullable();
            $table->date('delivered_date')->nullable();

            // Outcome
            $table->string('visa_number', 60)->nullable();
            $table->date('visa_issue_date')->nullable();
            $table->date('visa_expiry_date')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('required_documents')->nullable(); // [{name, received:bool}]

            // Sourcing
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('supplier_phone', 30)->nullable();
            $table->string('contact_type', 20)->default('self'); // self|agent|direct_agent

            // Referral
            $table->string('referrer_name')->nullable();
            $table->string('referrer_phone', 30)->nullable();
            $table->decimal('referrer_commission', 12, 2)->default(0);
            $table->string('referrer_commission_status', 20)->default('pending'); // pending|disbursed
            $table->string('referrer_disbursement_method', 50)->nullable();
            $table->date('referrer_paid_at')->nullable();

            // Money
            $table->string('currency', 10)->default('BDT');
            $table->decimal('exchange_rate', 12, 4)->default(1);
            $table->decimal('purchase_price', 14, 2)->default(0); // embassy/agent cost
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('additional_charge', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->string('refund_status', 20)->nullable(); // pending|refunded

            // Workflow
            $table->string('status', 30)->default('inquiry');
            // inquiry|documents_pending|submitted|under_process|approved|rejected|cancelled|delivered
            $table->string('payment_status', 20)->default('unpaid'); // unpaid|partial|paid|refunded

            $table->text('notes')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'application_date']);
            $table->index('destination_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visa_applications');
    }
};
