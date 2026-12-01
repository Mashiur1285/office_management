<?php

namespace App\Exports;

use App\Models\OtherService;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OtherServicesExport implements FromCollection, WithHeadings, WithMapping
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
            'Ref No', 'Service Date', 'Category', 'Service', 'Customer', 'Phone', 'Passport No',
            'Persons', 'Destination', 'Institution', 'Course', 'Study Level', 'Intake',
            'Employer', 'Job Title', 'Work Permit No', 'Monthly Salary',
            'Hospital', 'Treatment', 'Appointment',
            'Expected Completion', 'Completed On',
            'Contact Type', 'Agent / Supplier', 'Referrer', 'Referrer Commission', 'Ref. Comm Status',
            'Currency', 'Purchase Price', 'Selling Price', 'Service Charge', 'Discount',
            'Total Amount', 'Paid', 'Due', 'Gross Profit', 'Status', 'Payment Status',
        ];
    }

    public function map($record): array
    {
        return [
            $record->booking_ref,
            $this->date($record->service_date),
            OtherService::CATEGORIES[$record->service_category] ?? $record->service_category,
            $record->service_name,
            $record->customer_name,
            $record->customer_phone,
            $record->passport_number,
            $record->no_of_persons,
            $record->destination_country,
            $record->institution_name,
            $record->course_name,
            $record->study_level ? (OtherService::STUDY_LEVELS[$record->study_level] ?? $record->study_level) : '',
            $record->intake_session,
            $record->employer_name,
            $record->job_title,
            $record->work_permit_no,
            $record->monthly_salary ? (float) $record->monthly_salary : '',
            $record->hospital_name,
            $record->treatment_type,
            $this->date($record->appointment_date),
            $this->date($record->expected_completion_date),
            $this->date($record->completion_date),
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
            OtherService::STATUSES[$record->status] ?? $record->status,
            ucfirst((string) $record->payment_status),
        ];
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '';
    }
}
