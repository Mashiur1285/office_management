<?php

namespace App\Models;

use App\Models\Concerns\ServiceBooking;
use Illuminate\Database\Eloquent\Model;

class TransportBooking extends Model
{
    use ServiceBooking;

    public const STATUSES = [
        'pending'    => 'Pending',
        'confirmed'  => 'Confirmed',
        'dispatched' => 'Dispatched',
        'ongoing'    => 'Ongoing',
        'completed'  => 'Completed',
        'cancelled'  => 'Cancelled',
        'no_show'    => 'No Show',
    ];

    public const SERVICE_TYPES = [
        'airport_pickup' => 'Airport Pickup',
        'airport_drop'   => 'Airport Drop',
        'city_tour'      => 'City Tour',
        'intercity'      => 'Intercity Transfer',
        'hourly'         => 'Hourly Rental',
        'daily'          => 'Daily Rental',
        'ziyarah'        => 'Ziyarah / Pilgrimage',
        'shuttle'        => 'Shuttle',
        'other'          => 'Other',
    ];

    public const TRANSPORT_TYPES = [
        'car'         => 'Car (Sedan)',
        'suv'         => 'SUV',
        'microbus'    => 'Microbus',
        'van'         => 'Van',
        'minibus'     => 'Minibus',
        'bus'         => 'Bus',
        'coach'       => 'Coach',
        'train'       => 'Train',
        'ferry'       => 'Ferry / Launch',
        'private_jet' => 'Private Jet',
        'other'       => 'Other',
    ];

    protected $fillable = [
        'booking_ref',
        'client_id', 'passenger_name', 'passenger_phone', 'passenger_email',
        'no_of_passengers', 'luggage_count',
        'service_type', 'transport_type', 'vehicle_model', 'vehicle_number',
        'no_of_vehicles', 'no_of_days', 'with_driver', 'fuel_included', 'driver_name', 'driver_phone',
        'pickup_location', 'dropoff_location', 'pickup_date', 'pickup_time',
        'return_date', 'return_time', 'flight_number', 'route_notes',
        'agent_id', 'supplier_name', 'supplier_phone', 'contact_type',
        'referrer_name', 'referrer_phone', 'referrer_commission', 'referrer_commission_status',
        'referrer_disbursement_method', 'referrer_paid_at',
        'currency', 'exchange_rate', 'cost_per_day', 'rate_per_day',
        'purchase_price', 'selling_price', 'service_charge', 'additional_charge', 'discount',
        'total_amount', 'vat_rate', 'refund_amount', 'refund_status', 'paid_to_supplier', 'supplier_paid_at',
        'status', 'payment_status', 'notes', 'attachment_paths', 'created_by',
    ];

    protected $appends = ['total_paid_amount', 'due_amount', 'gross_profit'];

    protected function casts(): array
    {
        return [
            'pickup_date'         => 'date',
            'return_date'         => 'date',
            'supplier_paid_at'    => 'date',
            'referrer_paid_at'    => 'date',
            'with_driver'         => 'boolean',
            'fuel_included'       => 'boolean',
            'paid_to_supplier'    => 'boolean',
            'attachment_paths'    => 'array',
            'exchange_rate'       => 'decimal:4',
            'cost_per_day'        => 'decimal:2',
            'rate_per_day'        => 'decimal:2',
            'purchase_price'      => 'decimal:2',
            'selling_price'       => 'decimal:2',
            'service_charge'      => 'decimal:2',
            'additional_charge'   => 'decimal:2',
            'discount'            => 'decimal:2',
            'total_amount'        => 'decimal:2',
            'vat_rate'        => 'decimal:2',
            'refund_amount'       => 'decimal:2',
            'referrer_commission' => 'decimal:2',
        ];
    }

    public static function refPrefix(): string
    {
        return 'TRN';
    }

    public static function searchableColumns(): array
    {
        return [
            'booking_ref', 'passenger_name', 'passenger_phone', 'passenger_email',
            'pickup_location', 'dropoff_location', 'vehicle_number', 'driver_name',
            'flight_number', 'referrer_name', 'supplier_name',
        ];
    }

    /**
     * Vehicles x days on both sides of the trade.
     */
    protected function deriveSellingPrice(): void
    {
        $units = max(1, (int) $this->no_of_vehicles) * max(1, (int) $this->no_of_days);

        $this->purchase_price = round((float) $this->cost_per_day * $units, 2);
        $this->selling_price  = round((float) $this->rate_per_day * $units, 2);
    }
}
