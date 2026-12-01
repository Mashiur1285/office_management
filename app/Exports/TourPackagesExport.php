<?php

namespace App\Exports;

use App\Models\TourPackage;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TourPackagesExport implements FromCollection, WithHeadings, WithMapping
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
            'Ref No', 'Booking Date', 'Lead Traveller', 'Phone', 'Package', 'Package Code',
            'Package Type', 'Destination', 'Cities', 'Departure', 'Return', 'Days', 'Nights',
            'Adults', 'Children', 'Infants', 'Total Pax', 'Visa Incl.', 'Ticket Incl.',
            'Contact Type', 'Agent / Supplier', 'Referrer', 'Referrer Commission', 'Ref. Comm Status',
            'Currency', 'Cost / Pax', 'Price / Pax', 'Purchase Price', 'Selling Price', 'Discount',
            'Total Amount', 'Paid', 'Due', 'Gross Profit', 'Paid to Supplier', 'Status', 'Payment Status',
        ];
    }

    public function map($record): array
    {
        return [
            $record->booking_ref,
            $this->date($record->created_at),
            $record->lead_traveller_name,
            $record->lead_traveller_phone,
            $record->package_name,
            $record->package_code,
            TourPackage::PACKAGE_TYPES[$record->package_type] ?? $record->package_type,
            $record->destination_country,
            $record->destination_cities,
            $this->date($record->departure_date),
            $this->date($record->return_date),
            $record->duration_days,
            $record->duration_nights,
            $record->adults,
            $record->children,
            $record->infants,
            $record->total_pax,
            $record->visa_included ? 'Yes' : 'No',
            $record->air_ticket_included ? 'Yes' : 'No',
            ucfirst(str_replace('_', ' ', $record->contact_type)),
            $record->agent?->name ?: $record->supplier_name,
            $record->referrer_name,
            (float) $record->referrer_commission,
            ucfirst((string) $record->referrer_commission_status),
            $record->currency,
            (float) $record->cost_per_pax,
            (float) $record->price_per_pax,
            (float) $record->purchase_price,
            (float) $record->selling_price,
            (float) $record->discount,
            (float) $record->total_amount,
            $record->total_paid_amount,
            $record->due_amount,
            $record->gross_profit,
            $record->paid_to_supplier ? 'Yes' : 'No',
            TourPackage::STATUSES[$record->status] ?? $record->status,
            ucfirst((string) $record->payment_status),
        ];
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '';
    }
}
