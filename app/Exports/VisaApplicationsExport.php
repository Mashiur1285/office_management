<?php

namespace App\Exports;

use App\Models\VisaApplication;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class VisaApplicationsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected $records)
    {
    }

    public function collection()
    {
        return $this->records;
    }

    public function headings(): array
    {
        return [
            'Ref No', 'Application Date', 'Applicant', 'Phone', 'Passport No', 'Nationality',
            'Applicants', 'Destination', 'Visa Type', 'Entry Type', 'Embassy', 'Processing',
            'Appointment', 'Submitted', 'Decision', 'Visa No', 'Visa Expiry',
            'Contact Type', 'Agent / Supplier', 'Referrer', 'Referrer Commission', 'Ref. Comm Status',
            'Currency', 'Purchase Price', 'Selling Price', 'Service Charge', 'Discount',
            'Total Amount', 'Paid', 'Due', 'Gross Profit', 'Refund', 'Status', 'Payment Status',
        ];
    }

    public function map($record): array
    {
        return [
            $record->booking_ref,
            $this->date($record->application_date),
            $record->applicant_name,
            $record->applicant_phone,
            $record->passport_number,
            $record->nationality,
            $record->no_of_applicants,
            $record->destination_country,
            VisaApplication::VISA_TYPES[$record->visa_type] ?? $record->visa_type,
            ucfirst($record->entry_type),
            $record->embassy_name,
            ucfirst(str_replace('_', ' ', $record->processing_type)),
            $this->date($record->appointment_date),
            $this->date($record->submission_date),
            $this->date($record->decision_date),
            $record->visa_number,
            $this->date($record->visa_expiry_date),
            ucfirst(str_replace('_', ' ', $record->contact_type)),
            $record->agent?->name ?: $record->supplier_name,
            $record->referrer_name,
            (float) $record->referrer_commission,
            ucfirst((string) $record->referrer_commission_status),
            $record->currency,
            (float) $record->purchase_price,
            (float) $record->selling_price,
            (float) $record->service_charge,
            (float) $record->discount,
            (float) $record->total_amount,
            $record->total_paid_amount,
            $record->due_amount,
            $record->gross_profit,
            (float) $record->refund_amount,
            VisaApplication::STATUSES[$record->status] ?? $record->status,
            ucfirst((string) $record->payment_status),
        ];
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '';
    }
}
