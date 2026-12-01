<?php

namespace App\Models;

use App\Models\Concerns\HasTransitStops;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AirlineTicket extends Model
{
    use HasTransitStops;

    /** A real itinerary rarely runs longer than this, and a form must end somewhere. */
    public const MAX_LEGS = 6;

    protected $fillable = [
        'client_id',
        'passenger_name',
        'passenger_email',
        'secondary_email',
        'passenger_phone',
        'passport_number',
        'airline_name',
        'flight_number',
        'trip_type',
        'pnr',
        'reservation_pnr',
        'additional_passengers',
        'ticket_number',
        'ticket_class',
        'hand_luggage_kg',
        'hand_luggage_max_weight',
        'cabin_luggage_kg',
        'cabin_luggage_max_weight',
        'complementary_food',
        'issue_date',
        'origin',
        'destination',
        'airport_name',
        'terminal',
        'gate',
        'flight_date',
        'original_flight_date',
        'departure_time',
        'arrival_date',
        'arrival_time',
        'has_transit',
        'transits',
        'status',
        'is_purchased',
        'purchase_date',
        'total_amount',
        'vat_rate',
        'cost_amount',
        'supplier_name',
        'supplier_phone',
        'notes',
        'attachment_path',
        'attachment_paths',
        'free_cancellation_days',
        'partial_cancellation_days',
        'partial_cancellation_percent',
        'no_refund_hours',
        'created_by',
    ];

    protected $casts = [
        'flight_date'          => 'date:Y-m-d',
        'original_flight_date' => 'date:Y-m-d',
        'issue_date'           => 'date:Y-m-d',
        'arrival_date'         => 'date:Y-m-d',
        'has_transit'          => 'boolean',
        'complementary_food'   => 'boolean',
        'is_purchased'         => 'boolean',
        'purchase_date'        => 'date:Y-m-d',
        'total_amount'         => 'decimal:2',
        'vat_rate'             => 'decimal:2',
        'cost_amount'          => 'decimal:2',
        'additional_passengers' => 'array',
        'attachment_paths'     => 'array',
    ];

    public function legs(): HasMany
    {
        return $this->hasMany(AirlineTicketLeg::class)->orderBy('sequence');
    }

    /**
     * The journey as segments, whatever the ticket was saved with. Tickets
     * written before multi-city existed have no segment rows, so their own
     * columns stand in as the single segment they are.
     *
     * @return \Illuminate\Support\Collection<int, AirlineTicketLeg>
     */
    public function itinerary(): Collection
    {
        $legs = $this->relationLoaded('legs') ? $this->legs : $this->legs()->get();

        if ($legs->isNotEmpty()) {
            return $legs;
        }

        return collect([new AirlineTicketLeg([
            'airline_ticket_id'  => $this->getKey(),
            'sequence'           => 1,
            'airline_name'       => $this->airline_name,
            'flight_number'      => $this->flight_number,
            'ticket_class'       => $this->ticket_class,
            'origin'             => $this->origin,
            'destination'        => $this->destination,
            'departure_terminal' => $this->terminal,
            'departure_gate'     => $this->gate,
            'departure_date'     => $this->flight_date,
            'departure_time'     => $this->departure_time,
            'arrival_date'       => $this->arrival_date,
            'arrival_time'       => $this->arrival_time,
            'has_transit'        => $this->has_transit,
            'transits'           => $this->transits,
        ])]);
    }

    /**
     * Write the itinerary, and mirror its first segment onto the ticket's own
     * columns. Lists, exports, the dashboard and the notifications all read
     * those, so the outbound flight stays where they expect to find it.
     *
     * @param array<int, array<string, mixed>> $legs
     */
    public function syncLegs(array $legs): void
    {
        $legs = array_values(array_filter($legs, fn ($leg) => filled($leg['origin'] ?? null) && filled($leg['destination'] ?? null)));

        if ($legs === []) {
            return;
        }

        $this->legs()->delete();

        foreach ($legs as $index => $leg) {
            $this->legs()->create([
                'sequence'           => $index + 1,
                'airline_name'       => $leg['airline_name'] ?? null ?: $this->airline_name,
                'flight_number'      => $leg['flight_number'] ?? null ?: ($index === 0 ? $this->flight_number : null),
                'ticket_class'       => $leg['ticket_class'] ?? null ?: $this->ticket_class,
                'origin'             => $leg['origin'],
                'destination'        => $leg['destination'],
                'departure_terminal' => $leg['departure_terminal'] ?? null,
                'departure_gate'     => $leg['departure_gate'] ?? null,
                'arrival_terminal'   => $leg['arrival_terminal'] ?? null,
                'departure_date'     => $leg['departure_date'] ?? null,
                'departure_time'     => $leg['departure_time'] ?? null,
                'arrival_date'       => $leg['arrival_date'] ?? null,
                'arrival_time'       => $leg['arrival_time'] ?? null,
                'has_transit'        => (bool) ($leg['has_transit'] ?? false),
                'transits'           => $leg['transits'] ?? [],
            ]);
        }

        $first = $legs[0];

        $this->forceFill([
            'trip_type'      => count($legs) === 1 ? 'one_way' : ($this->isReturnOf($legs) ? 'round_trip' : 'multi_city'),
            'airline_name'   => $first['airline_name'] ?? null ?: $this->airline_name,
            'flight_number'  => $first['flight_number'] ?? null ?: $this->flight_number,
            'origin'         => $first['origin'],
            'destination'    => $first['destination'],
            'flight_date'    => $first['departure_date'] ?? $this->flight_date,
            'departure_time' => $first['departure_time'] ?? null,
            'arrival_date'   => $first['arrival_date'] ?? null,
            'arrival_time'   => $first['arrival_time'] ?? null,
            'has_transit'    => (bool) ($first['has_transit'] ?? false),
            'transits'       => $first['transits'] ?? [],
            'terminal'       => $first['departure_terminal'] ?? null,
            'gate'           => $first['departure_gate'] ?? null,
        ])->save();
    }

    /**
     * Two segments that end where the first began: a return, not a tour.
     *
     * @param array<int, array<string, mixed>> $legs
     */
    private function isReturnOf(array $legs): bool
    {
        return count($legs) === 2
            && strcasecmp(trim((string) $legs[1]['destination']), trim((string) $legs[0]['origin'])) === 0;
    }

    /**
     * All passengers under this PNR: the primary passenger followed by any additional ones.
     *
     * @return array<int, array{passenger_name: ?string, passport_number: ?string, ticket_number: ?string}>
     */
    public function allPassengers(): array
    {
        return array_merge(
            [[
                'passenger_name'  => $this->passenger_name,
                'passport_number' => $this->passport_number,
                'ticket_number'   => $this->ticket_number,
            ]],
            $this->additional_passengers ?? []
        );
    }

    /**
     * Normalized attachment paths supporting both legacy single-file and new multi-file storage.
     *
     * @return array<int, string>
     */
    public function attachmentPaths(): array
    {
        $paths = $this->attachment_paths ?? [];

        if ($this->attachment_path && ! in_array($this->attachment_path, $paths, true)) {
            array_unshift($paths, $this->attachment_path);
        }

        return array_values(array_filter($paths));
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function getTotalPaidAmountAttribute(): float
    {
        $payments = $this->payments()
            ->whereIn('type', ['payment', 'refund'])
            ->get(['type', 'amount']);

        return (float) $payments->where('type', 'payment')->sum('amount')
            - (float) $payments->where('type', 'refund')->sum('amount');
    }

    public function getDueAmountAttribute(): float
    {
        return max(0, (float) ($this->total_amount ?? 0) - $this->total_paid_amount);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'confirmed'  => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
            'rescheduled' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
            'cancelled'  => 'bg-red-50 text-red-700 ring-1 ring-red-200',
            'flown'      => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
            default      => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
        };
    }
}
