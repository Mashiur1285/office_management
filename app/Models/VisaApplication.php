<?php

namespace App\Models;

use App\Models\Concerns\ServiceBooking;
use Illuminate\Database\Eloquent\Model;

class VisaApplication extends Model
{
    use ServiceBooking;

    public const STATUSES = [
        'inquiry'            => 'Inquiry',
        'documents_pending'  => 'Documents Pending',
        'submitted'          => 'Submitted',
        'under_process'      => 'Under Process',
        'approved'           => 'Approved',
        'rejected'           => 'Rejected',
        'delivered'          => 'Delivered',
        'cancelled'          => 'Cancelled',
    ];

    public const VISA_TYPES = [
        'tourist'    => 'Tourist',
        'business'   => 'Business',
        'student'    => 'Student',
        'medical'    => 'Medical',
        'work'       => 'Work',
        'umrah'      => 'Umrah',
        'hajj'       => 'Hajj',
        'conference' => 'Conference',
        'transit'    => 'Transit',
        'family'     => 'Family / Visit',
        'other'      => 'Other',
    ];

    protected $fillable = [
        'booking_ref',
        'client_id', 'applicant_name', 'applicant_phone', 'applicant_email', 'applicant_address',
        'passport_number', 'passport_expiry', 'date_of_birth', 'nationality',
        'no_of_applicants', 'additional_applicants',
        'destination_country', 'visa_type', 'entry_type', 'duration_days',
        'embassy_name', 'processing_center', 'processing_type',
        'application_date', 'appointment_date', 'appointment_time', 'submission_date',
        'expected_delivery_date', 'decision_date', 'delivered_date',
        'visa_number', 'visa_issue_date', 'visa_expiry_date', 'rejection_reason', 'required_documents',
        'agent_id', 'supplier_name', 'supplier_phone', 'contact_type',
        'referrer_name', 'referrer_phone', 'referrer_commission', 'referrer_commission_status',
        'referrer_disbursement_method', 'referrer_paid_at',
        'currency', 'exchange_rate', 'purchase_price', 'selling_price', 'service_charge',
        'additional_charge', 'discount', 'total_amount', 'vat_rate', 'refund_amount', 'refund_status',
        'status', 'payment_status', 'notes', 'attachment_paths', 'created_by',
    ];

    protected $appends = ['total_paid_amount', 'due_amount', 'gross_profit'];

    protected function casts(): array
    {
        return [
            'passport_expiry'        => 'date',
            'date_of_birth'          => 'date',
            'application_date'       => 'date',
            'appointment_date'       => 'date',
            'submission_date'        => 'date',
            'expected_delivery_date' => 'date',
            'decision_date'          => 'date',
            'delivered_date'         => 'date',
            'visa_issue_date'        => 'date',
            'visa_expiry_date'       => 'date',
            'referrer_paid_at'       => 'date',
            'additional_applicants'  => 'array',
            'required_documents'     => 'array',
            'attachment_paths'       => 'array',
            'exchange_rate'          => 'decimal:4',
            'purchase_price'         => 'decimal:2',
            'selling_price'          => 'decimal:2',
            'service_charge'         => 'decimal:2',
            'additional_charge'      => 'decimal:2',
            'discount'               => 'decimal:2',
            'total_amount'           => 'decimal:2',
            'vat_rate'           => 'decimal:2',
            'refund_amount'          => 'decimal:2',
            'referrer_commission'    => 'decimal:2',
        ];
    }

    public static function refPrefix(): string
    {
        return 'VSA';
    }

    public static function searchableColumns(): array
    {
        return [
            'booking_ref', 'applicant_name', 'applicant_phone', 'applicant_email',
            'passport_number', 'destination_country', 'visa_number', 'referrer_name', 'supplier_name',
        ];
    }

    /**
     * A visa is only "open" while the embassy has not decided yet — used for the
     * pipeline counters on the index screen.
     */
    public function getIsOpenAttribute(): bool
    {
        return in_array($this->status, ['inquiry', 'documents_pending', 'submitted', 'under_process'], true);
    }
}
