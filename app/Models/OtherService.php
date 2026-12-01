<?php

namespace App\Models;

use App\Models\Concerns\ServiceBooking;
use Illuminate\Database\Eloquent\Model;

class OtherService extends Model
{
    use ServiceBooking;

    public const STATUSES = [
        'inquiry'           => 'Inquiry',
        'in_progress'       => 'In Progress',
        'documents_pending' => 'Documents Pending',
        'submitted'         => 'Submitted',
        'approved'          => 'Approved',
        'completed'         => 'Completed',
        'rejected'          => 'Rejected',
        'cancelled'         => 'Cancelled',
    ];

    public const CATEGORIES = [
        'student_counseling' => 'Student Counseling',
        'manpower'           => 'Manpower Services',
        'medical_tourism'    => 'Medical Tourism',
        'insurance'          => 'Travel Insurance',
        'attestation'        => 'Document Attestation',
        'translation'        => 'Translation Service',
        'other'              => 'Other',
    ];

    public const STUDY_LEVELS = [
        'language' => 'Language Course',
        'diploma'  => 'Diploma',
        'bachelor' => 'Bachelor',
        'master'   => 'Master',
        'phd'      => 'PhD',
    ];

    protected $fillable = [
        'booking_ref', 'service_category', 'service_name', 'description',
        'client_id', 'customer_name', 'customer_phone', 'customer_email', 'customer_address',
        'passport_number', 'date_of_birth', 'no_of_persons',
        'institution_name', 'course_name', 'study_level', 'intake_session',
        'destination_country', 'ielts_score', 'application_id',
        'employer_name', 'job_title', 'job_sector', 'work_permit_no',
        'contract_duration_months', 'demand_letter_no', 'monthly_salary',
        'hospital_name', 'treatment_type', 'appointment_date',
        'service_date', 'expected_completion_date', 'completion_date',
        'agent_id', 'supplier_name', 'supplier_phone', 'contact_type',
        'referrer_name', 'referrer_phone', 'referrer_commission', 'referrer_commission_status',
        'referrer_disbursement_method', 'referrer_paid_at',
        'currency', 'exchange_rate', 'purchase_price', 'selling_price', 'service_charge',
        'additional_charge', 'discount', 'total_amount', 'vat_rate', 'refund_amount', 'refund_status',
        'paid_to_supplier', 'supplier_paid_at',
        'status', 'payment_status', 'notes', 'attachment_paths', 'created_by',
    ];

    protected $appends = ['total_paid_amount', 'due_amount', 'gross_profit'];

    protected function casts(): array
    {
        return [
            'date_of_birth'            => 'date',
            'appointment_date'         => 'date',
            'service_date'             => 'date',
            'expected_completion_date' => 'date',
            'completion_date'          => 'date',
            'supplier_paid_at'         => 'date',
            'referrer_paid_at'         => 'date',
            'attachment_paths'         => 'array',
            'paid_to_supplier'         => 'boolean',
            'exchange_rate'            => 'decimal:4',
            'monthly_salary'           => 'decimal:2',
            'purchase_price'           => 'decimal:2',
            'selling_price'            => 'decimal:2',
            'service_charge'           => 'decimal:2',
            'additional_charge'        => 'decimal:2',
            'discount'                 => 'decimal:2',
            'total_amount'             => 'decimal:2',
            'vat_rate'             => 'decimal:2',
            'refund_amount'            => 'decimal:2',
            'referrer_commission'      => 'decimal:2',
        ];
    }

    public static function refPrefix(): string
    {
        return 'SRV';
    }

    public static function searchableColumns(): array
    {
        return [
            'booking_ref', 'service_name', 'customer_name', 'customer_phone', 'customer_email',
            'passport_number', 'institution_name', 'course_name', 'employer_name', 'job_title',
            'hospital_name', 'destination_country', 'referrer_name', 'supplier_name',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->service_category] ?? 'Other';
    }
}
