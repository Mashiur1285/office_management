<?php

namespace App\Models\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Transit stops and their layovers, shared by anything that can stop on the
 * way: a whole ticket, and each segment of a multi-city itinerary.
 */
trait HasTransitStops
{
    /**
     * Every reader — the form, the ticket page, the PDF, the emails — sees the
     * same tidy transit rows with the layover already worked out, whatever
     * shape the stored JSON is in.
     */
    protected function transits(): Attribute
    {
        $describe = fn ($rows) => array_values(array_map(
            fn ($transit) => static::describeTransit((array) $transit),
            is_array($rows) ? $rows : (json_decode((string) $rows, true) ?: []),
        ));

        return Attribute::make(
            get: fn ($value) => $describe($value),
            set: fn ($value) => json_encode($describe($value)),
        );
    }

    /**
     * A transit stop, tidied: the old single date/time is read as the arrival,
     * and the layover is worked out from how long the stop lasts.
     *
     * @return array{at: ?string, arrival_date: ?string, arrival_time: ?string, departure_date: ?string, departure_time: ?string, layover_minutes: ?int, layover: ?string}
     */
    public static function describeTransit(array $transit): array
    {
        $time = static fn (?string $value) => $value ? substr($value, 0, 5) : null;

        $arrivalDate   = $transit['arrival_date']   ?? $transit['date'] ?? null;
        $arrivalTime   = $time($transit['arrival_time'] ?? $transit['time'] ?? null);
        $departureDate = $transit['departure_date'] ?? null;
        $departureTime = $time($transit['departure_time'] ?? null);

        $minutes = static::layoverMinutes($arrivalDate, $arrivalTime, $departureDate, $departureTime);

        return [
            'at'              => $transit['at'] ?? null,
            'arrival_date'    => $arrivalDate ?: null,
            'arrival_time'    => $arrivalTime,
            'departure_date'  => $departureDate ?: null,
            'departure_time'  => $departureTime,
            'layover_minutes' => $minutes,
            'layover'         => $minutes === null ? null : static::layoverLabel($minutes),
        ];
    }

    /**
     * How long the passenger waits at the transit airport. A missing departure
     * date is read as the same day, rolling over to the next when the plane
     * leaves earlier in the clock than it landed.
     */
    public static function layoverMinutes(?string $arrivalDate, ?string $arrivalTime, ?string $departureDate, ?string $departureTime): ?int
    {
        if (! $arrivalTime || ! $departureTime) {
            return null;
        }

        // Whether the departure day was actually given decides if we may
        // assume the flight leaves the next morning.
        $departureDayKnown = (bool) $departureDate;

        if (! $arrivalDate && ! $departureDate) {
            // Times alone still tell us the wait, as long as we assume one day.
            $arrivalDate = $departureDate = '2000-01-01';
        }

        $arrivalDate   = $arrivalDate ?: $departureDate;
        $departureDate = $departureDate ?: $arrivalDate;

        try {
            $arrival   = Carbon::parse("{$arrivalDate} {$arrivalTime}");
            $departure = Carbon::parse("{$departureDate} {$departureTime}");
        } catch (\Exception) {
            return null;
        }

        if ($departure->lessThan($arrival) && ! $departureDayKnown) {
            $departure->addDay();
        }

        $minutes = (int) $arrival->diffInMinutes($departure, false);

        return $minutes < 0 ? null : $minutes;
    }

    public static function layoverLabel(int $minutes): string
    {
        $days  = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins  = $minutes % 60;

        $parts = array_filter([
            $days ? "{$days}d" : null,
            $hours ? "{$hours}h" : null,
            $mins || ($days === 0 && $hours === 0) ? "{$mins}m" : null,
        ]);

        return implode(' ', $parts);
    }
}
