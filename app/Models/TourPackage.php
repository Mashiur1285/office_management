<?php

namespace App\Models;

use App\Models\Concerns\ServiceBooking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TourPackage extends Model
{
    use ServiceBooking;

    public const STATUSES = [
        'inquiry'     => 'Inquiry',
        'quoted'      => 'Quoted',
        'confirmed'   => 'Confirmed',
        'in_progress' => 'In Progress',
        'completed'   => 'Completed',
        'cancelled'   => 'Cancelled',
    ];

    public const PACKAGE_TYPES = [
        'umrah'         => 'Umrah',
        'hajj'          => 'Hajj',
        'group_tour'    => 'Group Tour',
        'fit'           => 'FIT (Individual)',
        'honeymoon'     => 'Honeymoon',
        'corporate'     => 'Corporate / MICE',
        'student_tour'  => 'Student Tour',
        'pilgrimage'    => 'Pilgrimage',
        'adventure'     => 'Adventure',
        'cruise'        => 'Cruise',
        'other'         => 'Other',
    ];

    protected $fillable = [
        'booking_ref',
        'client_id', 'lead_traveller_name', 'lead_traveller_phone', 'lead_traveller_email',
        'lead_traveller_address', 'passport_number',
        'package_name', 'package_code', 'package_type', 'destination_country', 'destination_cities',
        'departure_date', 'return_date', 'duration_days', 'duration_nights',
        'adults', 'children', 'infants', 'travellers',
        'itinerary', 'inclusions', 'exclusions', 'hotel_details', 'room_type', 'meal_plan',
        'transport_details', 'visa_included', 'air_ticket_included', 'insurance_included',
        'tour_guide_name', 'tour_guide_phone',
        'agent_id', 'supplier_name', 'supplier_phone', 'contact_type',
        'referrer_name', 'referrer_phone', 'referrer_commission', 'referrer_commission_status',
        'referrer_disbursement_method', 'referrer_paid_at',
        'currency', 'exchange_rate', 'cost_per_pax', 'price_per_pax',
        'purchase_price', 'selling_price', 'service_charge', 'additional_charge', 'discount',
        'total_amount', 'vat_rate', 'refund_amount', 'refund_status', 'paid_to_supplier', 'supplier_paid_at',
        'status', 'payment_status', 'notes', 'attachment_paths', 'created_by',
    ];

    protected $appends = ['total_paid_amount', 'due_amount', 'gross_profit', 'total_pax'];

    protected function casts(): array
    {
        return [
            'departure_date'       => 'date',
            'return_date'          => 'date',
            'supplier_paid_at'     => 'date',
            'referrer_paid_at'     => 'date',
            'travellers'           => 'array',
            'itinerary'            => 'array',
            'attachment_paths'     => 'array',
            'visa_included'        => 'boolean',
            'air_ticket_included'  => 'boolean',
            'insurance_included'   => 'boolean',
            'paid_to_supplier'     => 'boolean',
            'exchange_rate'        => 'decimal:4',
            'cost_per_pax'         => 'decimal:2',
            'price_per_pax'        => 'decimal:2',
            'purchase_price'       => 'decimal:2',
            'selling_price'        => 'decimal:2',
            'service_charge'       => 'decimal:2',
            'additional_charge'    => 'decimal:2',
            'discount'             => 'decimal:2',
            'total_amount'         => 'decimal:2',
            'vat_rate'         => 'decimal:2',
            'refund_amount'        => 'decimal:2',
            'referrer_commission'  => 'decimal:2',
        ];
    }

    public static function refPrefix(): string
    {
        return 'TUR';
    }

    public static function searchableColumns(): array
    {
        return [
            'booking_ref', 'lead_traveller_name', 'lead_traveller_phone', 'lead_traveller_email',
            'package_name', 'package_code', 'destination_country', 'destination_cities',
            'referrer_name', 'supplier_name',
        ];
    }

    /**
     * Infants are not charged a package seat, so paying pax = adults + children.
     * Trip length is derived from the travel dates.
     */
    protected function deriveSellingPrice(): void
    {
        if ($this->departure_date && $this->return_date) {
            $nights = Carbon::parse($this->departure_date)->diffInDays(Carbon::parse($this->return_date));
            $this->duration_nights = max(0, (int) $nights);
            $this->duration_days   = max(1, (int) $nights + 1);
        }

        $pax = $this->payingPax();

        $this->purchase_price = round((float) $this->cost_per_pax * $pax, 2);
        $this->selling_price  = round((float) $this->price_per_pax * $pax, 2);
    }

    public function payingPax(): int
    {
        return max(1, (int) $this->adults + (int) $this->children);
    }

    public function getTotalPaxAttribute(): int
    {
        return (int) $this->adults + (int) $this->children + (int) $this->infants;
    }
}
