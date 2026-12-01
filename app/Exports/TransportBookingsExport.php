<?php

namespace App\Exports;

use App\Models\TransportBooking;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TransportBookingsExport implements FromCollection, WithHeadings, WithMapping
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
            'Ref No', 'Booking Date', 'Passenger', 'Phone', 'Pax', 'Service Type', 'Transport Type',
            'Vehicle Model', 'Vehicle No', 'Vehicles', 'Days', 'Driver', 'Driver Phone',
            'Pickup', 'Dropoff', 'Pickup Date', 'Pickup Time', 'Return Date', 'Flight No',
            'Contact Type', 'Agent / Supplier', 'Referrer', 'Referrer Commission', 'Ref. Comm Status',
            'Currency', 'Cost / Day', 'Rate / Day', 'Purchase Price', 'Selling Price', 'Discount',
            'Total Amount', 'Paid', 'Due', 'Gross Profit', 'Paid to Supplier', 'Status', 'Payment Status',
        ];
    }

    public function map($record): array
    {
        return [
            $record->booking_ref,
            $this->date($record->created_at),
            $record->passenger_name,
            $record->passenger_phone,
            $record->no_of_passengers,
            TransportBooking::SERVICE_TYPES[$record->service_type] ?? $record->service_type,
            TransportBooking::TRANSPORT_TYPES[$record->transport_type] ?? $record->transport_type,
            $record->vehicle_model,
            $record->vehicle_number,
            $record->no_of_vehicles,
            $record->no_of_days,
            $record->driver_name,
            $record->driver_phone,
            $record->pickup_location,
            $record->dropoff_location,
            $this->date($record->pickup_date),
            $record->pickup_time,
            $this->date($record->return_date),
            $record->flight_number,
            ucfirst(str_replace('_', ' ', $record->contact_type)),
            $record->agent?->name ?: $record->supplier_name,
            $record->referrer_name,
            (float) $record->referrer_commission,
            ucfirst((string) $record->referrer_commission_status),
            $record->currency,
            (float) $record->cost_per_day,
            (float) $record->rate_per_day,
            (float) $record->purchase_price,
            (float) $record->selling_price,
            (float) $record->discount,
            (float) $record->total_amount,
            $record->total_paid_amount,
            $record->due_amount,
            $record->gross_profit,
            $record->paid_to_supplier ? 'Yes' : 'No',
            TransportBooking::STATUSES[$record->status] ?? $record->status,
            ucfirst((string) $record->payment_status),
        ];
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '';
    }
}
