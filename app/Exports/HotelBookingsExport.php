<?php

namespace App\Exports;

use App\Models\HotelBooking;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class HotelBookingsExport implements FromCollection, WithHeadings, WithMapping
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
            'Ref No', 'Booking Date', 'Guest', 'Phone', 'Guests', 'Hotel', 'City', 'Country',
            'Confirmation No', 'Booking Type', 'Check-In', 'Check-Out', 'Nights', 'Rooms',
            'Room Type', 'Meal Plan', 'Contact Type', 'Agent / Supplier', 'Referrer',
            'Referrer Commission', 'Ref. Comm Status', 'Currency',
            'Cost / Night', 'Rate / Night', 'Purchase Price', 'Selling Price', 'Discount',
            'Total Amount', 'Paid', 'Due', 'Gross Profit', 'Paid to Supplier', 'Status', 'Payment Status',
        ];
    }

    public function map($record): array
    {
        return [
            $record->booking_ref,
            $this->date($record->created_at),
            $record->guest_name,
            $record->guest_phone,
            $record->total_guests,
            $record->hotel_name,
            $record->city,
            $record->country,
            $record->confirmation_no,
            ucfirst((string) $record->booking_type),
            $this->date($record->check_in),
            $this->date($record->check_out),
            $record->nights,
            $record->no_of_rooms,
            $record->room_type,
            HotelBooking::MEAL_PLANS[$record->meal_plan] ?? $record->meal_plan,
            ucfirst(str_replace('_', ' ', $record->contact_type)),
            $record->agent?->name ?: $record->supplier_name,
            $record->referrer_name,
            (float) $record->referrer_commission,
            ucfirst((string) $record->referrer_commission_status),
            $record->currency,
            (float) $record->cost_per_night,
            (float) $record->rate_per_night,
            (float) $record->purchase_price,
            (float) $record->selling_price,
            (float) $record->discount,
            (float) $record->total_amount,
            $record->total_paid_amount,
            $record->due_amount,
            $record->gross_profit,
            $record->paid_to_supplier ? 'Yes' : 'No',
            HotelBooking::STATUSES[$record->status] ?? $record->status,
            ucfirst((string) $record->payment_status),
        ];
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '';
    }
}
