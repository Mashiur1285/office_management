<?php

namespace App\Models;

use App\Models\Concerns\ServiceBooking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class HotelBooking extends Model
{
    use ServiceBooking;

    public const STATUSES = [
        'pending'     => 'Pending',
        'confirmed'   => 'Confirmed',
        'checked_in'  => 'Checked In',
        'checked_out' => 'Checked Out',
        'cancelled'   => 'Cancelled',
        'no_show'     => 'No Show',
    ];

    public const MEAL_PLANS = [
        'RO' => 'Room Only',
        'BB' => 'Bed & Breakfast',
        'HB' => 'Half Board',
        'FB' => 'Full Board',
        'AI' => 'All Inclusive',
    ];

    public const ROOM_TYPES = [
        'single' => 'Single', 'double' => 'Double', 'twin' => 'Twin',
        'triple' => 'Triple', 'quad' => 'Quad', 'suite' => 'Suite',
        'family' => 'Family', 'deluxe' => 'Deluxe',
    ];

    protected $fillable = [
        'booking_ref',
        'client_id', 'guest_name', 'guest_phone', 'guest_email', 'passport_number',
        'adults', 'children', 'additional_guests',
        'hotel_name', 'hotel_address', 'city', 'country', 'star_rating',
        'confirmation_no', 'booking_source', 'booking_type',
        'check_in', 'check_out', 'nights', 'room_type', 'no_of_rooms', 'meal_plan', 'special_request',
        'agent_id', 'supplier_name', 'supplier_phone', 'contact_type',
        'referrer_name', 'referrer_phone', 'referrer_commission', 'referrer_commission_status',
        'referrer_disbursement_method', 'referrer_paid_at',
        'currency', 'exchange_rate', 'cost_per_night', 'rate_per_night',
        'purchase_price', 'selling_price', 'service_charge', 'additional_charge', 'discount',
        'total_amount', 'vat_rate', 'refund_amount', 'refund_status', 'paid_to_supplier', 'supplier_paid_at',
        'free_cancellation_until', 'cancellation_policy',
        'status', 'payment_status', 'notes', 'attachment_paths', 'created_by',
    ];

    protected $appends = ['total_paid_amount', 'due_amount', 'gross_profit'];

    protected function casts(): array
    {
        return [
            'check_in'                => 'date',
            'check_out'               => 'date',
            'free_cancellation_until' => 'date',
            'supplier_paid_at'        => 'date',
            'referrer_paid_at'        => 'date',
            'additional_guests'       => 'array',
            'attachment_paths'        => 'array',
            'paid_to_supplier'        => 'boolean',
            'exchange_rate'           => 'decimal:4',
            'cost_per_night'          => 'decimal:2',
            'rate_per_night'          => 'decimal:2',
            'purchase_price'          => 'decimal:2',
            'selling_price'           => 'decimal:2',
            'service_charge'          => 'decimal:2',
            'additional_charge'       => 'decimal:2',
            'discount'                => 'decimal:2',
            'total_amount'            => 'decimal:2',
            'vat_rate'            => 'decimal:2',
            'refund_amount'           => 'decimal:2',
            'referrer_commission'     => 'decimal:2',
        ];
    }

    public static function refPrefix(): string
    {
        return 'HTL';
    }

    public static function searchableColumns(): array
    {
        return [
            'booking_ref', 'guest_name', 'guest_phone', 'guest_email', 'hotel_name',
            'city', 'country', 'confirmation_no', 'referrer_name', 'supplier_name',
        ];
    }

    /**
     * Rooms x nights on both the buy and the sell side; nights itself is derived
     * from the stay dates so the two can never drift apart.
     */
    protected function deriveSellingPrice(): void
    {
        if ($this->check_in && $this->check_out) {
            $nights = Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out));
            $this->nights = max(1, (int) $nights);
        }

        $units = max(1, (int) $this->nights) * max(1, (int) $this->no_of_rooms);

        $this->purchase_price = round((float) $this->cost_per_night * $units, 2);
        $this->selling_price  = round((float) $this->rate_per_night * $units, 2);
    }

    public function getTotalGuestsAttribute(): int
    {
        return (int) $this->adults + (int) $this->children;
    }
}
