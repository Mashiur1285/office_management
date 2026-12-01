<?php

namespace App\Models;

use App\Models\Concerns\HasTransitStops;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One flight segment of a ticket's itinerary: DAC → DXB, then DXB → DAC.
 * A one-way ticket has a single segment; a return has two; a multi-city trip
 * has one per hop.
 */
class AirlineTicketLeg extends Model
{
    use HasTransitStops;

    protected $fillable = [
        'airline_ticket_id',
        'sequence',
        'airline_name',
        'flight_number',
        'ticket_class',
        'origin',
        'destination',
        'departure_terminal',
        'departure_gate',
        'arrival_terminal',
        'departure_date',
        'departure_time',
        'arrival_date',
        'arrival_time',
        'has_transit',
        'transits',
    ];

    protected $casts = [
        'sequence'       => 'integer',
        'departure_date' => 'date:Y-m-d',
        'arrival_date'   => 'date:Y-m-d',
        'has_transit'    => 'boolean',
    ];

    protected $appends = ['route'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(AirlineTicket::class, 'airline_ticket_id');
    }

    public function getRouteAttribute(): string
    {
        return trim(($this->origin ?? '') . ' → ' . ($this->destination ?? ''), ' →');
    }

    /**
     * How long the passenger waits at the airport before this segment leaves —
     * the connection time a GDS prints between two flights.
     */
    public function connectionAfter(?self $next): ?string
    {
        if (! $next) {
            return null;
        }

        $time = static fn ($value) => $value ? substr((string) $value, 0, 5) : null;

        $minutes = static::layoverMinutes(
            $this->arrival_date?->format('Y-m-d'),
            $time($this->arrival_time),
            $next->departure_date?->format('Y-m-d'),
            $time($next->departure_time),
        );

        return $minutes === null ? null : static::layoverLabel($minutes);
    }
}
