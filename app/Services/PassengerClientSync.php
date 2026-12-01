<?php

namespace App\Services;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\TourPackage;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Keeps the client list in step with the people named on a booking.
 *
 * Every traveller on a record — the primary one plus each row of its repeater —
 * gets a client record, and the resolved ids are written back onto the booking
 * so the link survives later edits.
 *
 * A map tells the service where the names live on a given model:
 *
 *   [
 *       'source'   => 'visa',                 // stamped on clients it creates
 *       'name'     => 'applicant_name',
 *       'phone'    => 'applicant_phone',      // optional
 *       'email'    => 'applicant_email',      // optional
 *       'passport' => 'passport_number',
 *       'people'   => [                       // optional repeater
 *           'field'    => 'additional_applicants',
 *           'name'     => 'name',
 *           'passport' => 'passport_number',
 *       ],
 *   ]
 */
class PassengerClientSync
{
    /** Clients typed in by hand. Anything else was created from a booking. */
    public const MANUAL = 'manual';

    /**
     * Where the people live on each model. A model absent from this list is
     * never synced — TransportBooking, for one, records no passport number,
     * and a client cannot be registered without it.
     */
    public const MAPS = [
        AirlineTicket::class => [
            'source'   => 'air_ticket',
            'name'     => 'passenger_name',
            'phone'    => 'passenger_phone',
            'email'    => 'passenger_email',
            'passport' => 'passport_number',
            'people'   => ['field' => 'additional_passengers', 'name' => 'passenger_name', 'passport' => 'passport_number'],
        ],
        VisaApplication::class => [
            'source'   => 'visa',
            'name'     => 'applicant_name',
            'phone'    => 'applicant_phone',
            'email'    => 'applicant_email',
            'passport' => 'passport_number',
            'people'   => ['field' => 'additional_applicants', 'name' => 'name', 'passport' => 'passport_number'],
        ],
        HotelBooking::class => [
            'source'   => 'hotel',
            'name'     => 'guest_name',
            'phone'    => 'guest_phone',
            'email'    => 'guest_email',
            'passport' => 'passport_number',
            'people'   => ['field' => 'additional_guests', 'name' => 'name', 'passport' => 'passport_number'],
        ],
        TourPackage::class => [
            'source'   => 'tour',
            'name'     => 'lead_traveller_name',
            'phone'    => 'lead_traveller_phone',
            'email'    => 'lead_traveller_email',
            'passport' => 'passport_number',
            'people'   => ['field' => 'travellers', 'name' => 'name', 'passport' => 'passport_number'],
        ],
        OtherService::class => [
            'source'   => 'other_service',
            'name'     => 'customer_name',
            'phone'    => 'customer_phone',
            'email'    => 'customer_email',
            'passport' => 'passport_number',
        ],
    ];

    /**
     * Register everyone on a booking, if its model declares a map.
     */
    public function sync(Model $record): void
    {
        $map = self::MAPS[$record::class] ?? null;

        if ($map === null) {
            return;
        }

        /** @var array<string, Client> $seen people already resolved in this run */
        $seen = [];

        $primary = $this->resolve([
            'name'            => $record->{$map['name']},
            'passport_number' => $record->{$map['passport']},
            'mobile'          => isset($map['phone']) ? $record->{$map['phone']} : null,
            'email'           => isset($map['email']) ? $record->{$map['email']} : null,
        ], $map['source'], $seen, $record->client_id);

        $changes = ['client_id' => $primary?->id];

        if ($people = $map['people'] ?? null) {
            $synced = [];

            foreach ($record->{$people['field']} ?? [] as $row) {
                $client = $this->resolve([
                    'name'            => $row[$people['name']] ?? null,
                    'passport_number' => $row[$people['passport']] ?? null,
                ], $map['source'], $seen, $row['client_id'] ?? null);

                $row['client_id'] = $client?->id;
                $synced[] = $row;
            }

            if ($synced !== []) {
                $changes[$people['field']] = $synced;
            }
        }

        $record->forceFill($changes)->save();
    }

    /**
     * Find the client for one person, or create them.
     */
    private function resolve(array $attributes, string $source, array &$seen, int|string|null $linkedId = null): ?Client
    {
        $name     = $this->clean($attributes['name'] ?? null);
        $passport = $this->clean($attributes['passport_number'] ?? null);
        $mobile   = $this->clean($attributes['mobile'] ?? null);
        $email    = $this->clean($attributes['email'] ?? null);

        // A row with no name is an empty placeholder, not a person.
        if ($name === null) {
            return null;
        }

        $key = $this->dedupeKey($name, $passport, $mobile, $email);
        if (isset($seen[$key])) {
            return $seen[$key];
        }

        $values = array_filter([
            'name'            => $name,
            'passport_number' => $passport,
            'mobile'          => $mobile,
            'email'           => $email,
        ], fn ($value) => $value !== null);

        $client = $this->findExisting($name, $passport, $mobile, $email, $linkedId);

        if ($client) {
            $this->applyUpdate($client, $values);
        } elseif ($passport !== null) {
            $client = $this->createClient($values, $passport, $source);
        } else {
            // A client cannot be registered without a passport number. New
            // bookings can no longer reach this point — only legacy records
            // can, so leave the person unlinked instead of failing the save.
            return null;
        }

        $seen[$key] = $client;
        if ($passport !== null) {
            $seen['passport:' . mb_strtolower($passport)] = $client;
        }

        return $client;
    }

    private function findExisting(string $name, ?string $passport, ?string $mobile, ?string $email, int|string|null $linkedId): ?Client
    {
        // 1. The client this person was already linked to.
        if ($linkedId && $client = Client::find($linkedId)) {
            return $client;
        }

        // 2. Passport is the strongest identity we have.
        if ($passport !== null && $client = Client::where('passport_number', $passport)->first()) {
            return $client;
        }

        if ($passport !== null) {
            return null;
        }

        // 3. No passport: fall back to name plus a contact detail.
        if ($mobile !== null || $email !== null) {
            return Client::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                ->when($mobile !== null, fn ($q) => $q->where('mobile', $mobile))
                ->when($mobile === null, fn ($q) => $q->where('email', $email))
                ->first();
        }

        // 4. Nothing but a name: only match a previous skeletal record from a
        //    booking, never a real client that happens to share the name.
        return Client::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->where('source', '!=', self::MANUAL)
            ->whereNull('mobile')
            ->whereNull('email')
            ->first();
    }

    /**
     * Auto-created clients follow the booking. Clients entered by hand keep
     * their data — a booking may only fill in blanks.
     */
    private function applyUpdate(Client $client, array $values): void
    {
        $isAuto  = $client->source !== self::MANUAL;
        $changes = [];

        foreach ($values as $field => $value) {
            $current = $client->{$field};

            if ($isAuto || $current === null || $current === '') {
                $changes[$field] = $value;
            }
        }

        // Never steal a passport number that belongs to another client.
        if (isset($changes['passport_number'])
            && Client::where('passport_number', $changes['passport_number'])
                ->whereKeyNot($client->getKey())
                ->exists()) {
            unset($changes['passport_number']);
        }

        $client->fill($changes);

        if ($client->isDirty()) {
            $client->save();
        }
    }

    private function createClient(array $values, string $passport, string $source): Client
    {
        try {
            return Client::create($values + ['source' => $source]);
        } catch (QueryException $e) {
            // Someone inserted the same passport between our lookup and insert.
            $client = Client::where('passport_number', $passport)->first();

            if (! $client) {
                throw $e;
            }

            $this->applyUpdate($client, $values);

            return $client;
        }
    }

    private function dedupeKey(string $name, ?string $passport, ?string $mobile, ?string $email): string
    {
        if ($passport !== null) {
            return 'passport:' . mb_strtolower($passport);
        }

        return 'name:' . mb_strtolower($name) . '|' . mb_strtolower((string) ($mobile ?? $email));
    }

    private function clean(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
