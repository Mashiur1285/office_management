<?php

namespace App\Http\Controllers;

use App\Exports\AirlineTicketsExport;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CreditNoteItem;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\SupplierPayment;
use App\Notifications\FlightDateChangedNotification;
use App\Notifications\TicketCreatedNotification;
use App\Services\PassengerClientSync;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class AirlineTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $tickets = $this->filteredQuery($request)->paginate(20)->withQueryString();

        $stats = [
            'total'       => AirlineTicket::count(),
            'confirmed'   => AirlineTicket::where('status', 'confirmed')->count(),
            'rescheduled' => AirlineTicket::where('status', 'rescheduled')->count(),
            'cancelled'   => AirlineTicket::where('status', 'cancelled')->count(),
        ];

        return Inertia::render('AirlineTickets/Index', [
            'tickets' => $tickets,
            'stats'   => $stats,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): Response
    {
        $clients = Client::select('id', 'name', 'email', 'mobile', 'passport_number')
            ->orderBy('name')
            ->get();

        return Inertia::render('AirlineTickets/Form', [
            'ticket'  => null,
            'clients' => $clients,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id'       => ['nullable', 'exists:clients,id'],
            'passenger_name'  => ['required', 'string', 'max:255'],
            'passenger_email' => ['nullable', 'email', 'max:255'],
            'secondary_email' => ['nullable', 'email', 'max:255', 'different:passenger_email'],
            'passenger_phone' => ['nullable', 'string', 'max:30'],
            'passport_number' => ['required', 'string', 'max:50'],
            'airline_name'    => ['required', 'string', 'max:255'],
            'flight_number'   => ['required', 'string', 'max:20'],
            'pnr'             => ['nullable', 'string', 'max:20'],
            'reservation_pnr' => ['nullable', 'string', 'max:20'],
            'ticket_number'   => ['nullable', 'string', 'max:50'],
            'additional_passengers'                   => ['nullable', 'array'],
            'additional_passengers.*.passenger_name'  => ['required', 'string', 'max:255'],
            'additional_passengers.*.passport_number' => ['required', 'string', 'max:50'],
            'additional_passengers.*.ticket_number'   => ['nullable', 'string', 'max:50'],
            'additional_passengers.*.client_id'       => ['nullable', 'integer', 'exists:clients,id'],
            'ticket_class'    => ['nullable', 'string', 'max:50'],
            'hand_luggage_kg'          => ['nullable', 'string', 'max:50'],
            'hand_luggage_max_weight'  => ['nullable', 'string', 'max:50'],
            'cabin_luggage_kg'         => ['nullable', 'string', 'max:50'],
            'cabin_luggage_max_weight' => ['nullable', 'string', 'max:50'],
            'complementary_food'       => ['boolean'],
            'issue_date'      => ['nullable', 'date'],
            'total_amount'    => ['nullable', 'numeric', 'min:0'],
            // The itinerary may arrive as segments; a ticket saved the older way
            // still sends a single route on the ticket itself.
            'origin'          => ['required_without:legs', 'string', 'max:100'],
            'destination'     => ['required_without:legs', 'string', 'max:100'],
            'airport_name'    => ['nullable', 'string', 'max:150'],
            'terminal'        => ['nullable', 'string', 'max:50'],
            'gate'            => ['nullable', 'string', 'max:50'],
            'flight_date'     => ['required_without:legs', 'date'],
            'trip_type'       => ['nullable', 'in:one_way,round_trip,multi_city'],
            'legs'                        => ['nullable', 'array', 'min:1', 'max:' . AirlineTicket::MAX_LEGS],
            'legs.*.airline_name'         => ['nullable', 'string', 'max:100'],
            'legs.*.flight_number'        => ['nullable', 'string', 'max:30'],
            'legs.*.ticket_class'         => ['nullable', 'string', 'max:50'],
            'legs.*.origin'               => ['required_with:legs', 'string', 'max:100'],
            'legs.*.destination'          => ['required_with:legs', 'string', 'max:100', 'different:legs.*.origin'],
            'legs.*.departure_terminal'   => ['nullable', 'string', 'max:50'],
            'legs.*.departure_gate'       => ['nullable', 'string', 'max:50'],
            'legs.*.arrival_terminal'     => ['nullable', 'string', 'max:50'],
            'legs.*.departure_date'       => ['required_with:legs', 'date'],
            'legs.*.departure_time'       => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.arrival_date'         => ['nullable', 'date'],
            'legs.*.arrival_time'         => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.has_transit'          => ['boolean'],
            'legs.*.transits'                     => ['nullable', 'array'],
            'legs.*.transits.*.at'                => ['nullable', 'string', 'max:100'],
            'legs.*.transits.*.arrival_date'      => ['nullable', 'date'],
            'legs.*.transits.*.arrival_time'      => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.transits.*.departure_date'    => ['nullable', 'date'],
            'legs.*.transits.*.departure_time'    => ['nullable', 'date_format:H:i,H:i:s'],
            'departure_time'  => ['nullable', 'date_format:H:i,H:i:s'],
            'arrival_date'    => ['nullable', 'date'],
            'arrival_time'    => ['nullable', 'date_format:H:i,H:i:s'],
            'has_transit'     => ['boolean'],
            'transits'        => ['nullable', 'array'],
            'transits.*.at'             => ['nullable', 'string', 'max:100'],
            'transits.*.arrival_date'   => ['nullable', 'date'],
            'transits.*.arrival_time'   => ['nullable', 'date_format:H:i,H:i:s'],
            'transits.*.departure_date' => ['nullable', 'date'],
            'transits.*.departure_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'status'          => ['required', 'in:confirmed,rescheduled,cancelled,flown'],
            'is_purchased'    => ['boolean'],
            'purchase_date'   => ['nullable', 'date'],
            'notes'           => ['nullable', 'string'],
            'attachments'     => ['nullable', 'array'],
            'attachments.*'   => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'free_cancellation_days'       => ['nullable', 'integer', 'min:0'],
            'partial_cancellation_days'    => ['nullable', 'integer', 'min:0'],
            'partial_cancellation_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'no_refund_hours'              => ['nullable', 'integer', 'min:0'],
        ], [], $this->fieldNames());

        $data['passenger_email'] = $data['passenger_email'] ?? '';

        if ($request->hasFile('attachments')) {
            $storedPaths = collect($request->file('attachments'))
                ->map(fn ($file) => $file->store('airline-tickets/attachments', 'public'))
                ->values()
                ->all();

            $data['attachment_paths'] = $storedPaths;
            $data['attachment_path'] = $storedPaths[0] ?? null;
        }

        unset($data['attachments']);

        $data['created_by'] = Auth::id();

        $legs = $this->legsFrom($data);
        $data = $this->withFirstLeg($data, $legs);

        $ticket = DB::transaction(function () use ($data, $legs) {
            $ticket = AirlineTicket::create($data);
            $ticket->syncLegs($legs);

            app(PassengerClientSync::class)->sync($ticket);

            return $ticket;
        });

        $emailSent = false;
        $emailRecipients = $this->ticketEmailRecipients($ticket);
        if ($emailRecipients !== []) {
            try {
                Notification::route('mail', $emailRecipients)
                    ->notify(new TicketCreatedNotification(
                        passengerName:  $ticket->passenger_name,
                        airlineName:    $ticket->airline_name,
                        flightNumber:   $ticket->flight_number,
                        origin:         $ticket->origin,
                        destination:    $ticket->destination,
                        flightDate:     Carbon::parse($ticket->flight_date)->format('d M Y'),
                        departureTime:  $ticket->departure_time,
                        pnr:            $ticket->pnr,
                        ticketNumber:   $ticket->ticket_number,
                        passportNumber: $ticket->passport_number,
                        issueDate:      $ticket->issue_date ? Carbon::parse($ticket->issue_date)->format('d M Y') : null,
                        arrivalDate:    $ticket->arrival_date ? Carbon::parse($ticket->arrival_date)->format('d M Y') : null,
                        arrivalTime:    $ticket->arrival_time,
                        transits:       $ticket->transits,
                        reservationPnr: $ticket->reservation_pnr,
                        passengers:      $ticket->allPassengers(),
                        attachmentPaths: $ticket->attachmentPaths(),
                        itinerary:       $this->itineraryFor($ticket),
                    ));
                $emailSent = true;
            } catch (\Throwable $e) {
                // Never let a mail/queue failure break ticket creation.
                \Log::error('Ticket confirmation email failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('airline-tickets.show', $ticket)
            ->with('success', $emailSent
                ? 'Ticket created and confirmation email sent.'
                : 'Ticket created successfully.');
    }

    public function show(AirlineTicket $airlineTicket): Response
    {
        $airlineTicket->load('client', 'creator', 'legs');
        $this->appendTicketAttachmentMetadata($airlineTicket);

        return Inertia::render('AirlineTickets/Show', [
            'ticket'    => $airlineTicket,
            'itinerary' => $this->itineraryFor($airlineTicket),
        ]);
    }

    public function edit(AirlineTicket $airlineTicket): Response
    {
        $clients = Client::select('id', 'name', 'email', 'mobile', 'passport_number')
            ->orderBy('name')
            ->get();

        $this->appendTicketAttachmentMetadata($airlineTicket);
        $airlineTicket->load('legs');
        $airlineTicket->setAttribute('legs', $this->itineraryFor($airlineTicket));

        return Inertia::render('AirlineTickets/Form', [
            'ticket'  => $airlineTicket,
            'clients' => $clients,
            // Set when an invoice already fixes this ticket's price.
            'priceLockedBy' => $this->invoiceNumberFor($airlineTicket),
        ]);
    }

    public function update(Request $request, AirlineTicket $airlineTicket): RedirectResponse
    {
        $data = $request->validate([
            'client_id'       => ['nullable', 'exists:clients,id'],
            'passenger_name'  => ['required', 'string', 'max:255'],
            'passenger_email' => ['nullable', 'email', 'max:255'],
            'secondary_email' => ['nullable', 'email', 'max:255', 'different:passenger_email'],
            'passenger_phone' => ['nullable', 'string', 'max:30'],
            'passport_number' => ['required', 'string', 'max:50'],
            'airline_name'    => ['required', 'string', 'max:255'],
            'flight_number'   => ['required', 'string', 'max:20'],
            'pnr'             => ['nullable', 'string', 'max:20'],
            'reservation_pnr' => ['nullable', 'string', 'max:20'],
            'ticket_number'   => ['nullable', 'string', 'max:50'],
            'additional_passengers'                   => ['nullable', 'array'],
            'additional_passengers.*.passenger_name'  => ['required', 'string', 'max:255'],
            'additional_passengers.*.passport_number' => ['required', 'string', 'max:50'],
            'additional_passengers.*.ticket_number'   => ['nullable', 'string', 'max:50'],
            'additional_passengers.*.client_id'       => ['nullable', 'integer', 'exists:clients,id'],
            'ticket_class'    => ['nullable', 'string', 'max:50'],
            'hand_luggage_kg'          => ['nullable', 'string', 'max:50'],
            'hand_luggage_max_weight'  => ['nullable', 'string', 'max:50'],
            'cabin_luggage_kg'         => ['nullable', 'string', 'max:50'],
            'cabin_luggage_max_weight' => ['nullable', 'string', 'max:50'],
            'complementary_food'       => ['boolean'],
            'issue_date'      => ['nullable', 'date'],
            'total_amount'    => ['nullable', 'numeric', 'min:0'],
            // The itinerary may arrive as segments; a ticket saved the older way
            // still sends a single route on the ticket itself.
            'origin'          => ['required_without:legs', 'string', 'max:100'],
            'destination'     => ['required_without:legs', 'string', 'max:100'],
            'airport_name'    => ['nullable', 'string', 'max:150'],
            'terminal'        => ['nullable', 'string', 'max:50'],
            'gate'            => ['nullable', 'string', 'max:50'],
            'flight_date'     => ['required_without:legs', 'date'],
            'trip_type'       => ['nullable', 'in:one_way,round_trip,multi_city'],
            'legs'                        => ['nullable', 'array', 'min:1', 'max:' . AirlineTicket::MAX_LEGS],
            'legs.*.airline_name'         => ['nullable', 'string', 'max:100'],
            'legs.*.flight_number'        => ['nullable', 'string', 'max:30'],
            'legs.*.ticket_class'         => ['nullable', 'string', 'max:50'],
            'legs.*.origin'               => ['required_with:legs', 'string', 'max:100'],
            'legs.*.destination'          => ['required_with:legs', 'string', 'max:100', 'different:legs.*.origin'],
            'legs.*.departure_terminal'   => ['nullable', 'string', 'max:50'],
            'legs.*.departure_gate'       => ['nullable', 'string', 'max:50'],
            'legs.*.arrival_terminal'     => ['nullable', 'string', 'max:50'],
            'legs.*.departure_date'       => ['required_with:legs', 'date'],
            'legs.*.departure_time'       => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.arrival_date'         => ['nullable', 'date'],
            'legs.*.arrival_time'         => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.has_transit'          => ['boolean'],
            'legs.*.transits'                     => ['nullable', 'array'],
            'legs.*.transits.*.at'                => ['nullable', 'string', 'max:100'],
            'legs.*.transits.*.arrival_date'      => ['nullable', 'date'],
            'legs.*.transits.*.arrival_time'      => ['nullable', 'date_format:H:i,H:i:s'],
            'legs.*.transits.*.departure_date'    => ['nullable', 'date'],
            'legs.*.transits.*.departure_time'    => ['nullable', 'date_format:H:i,H:i:s'],
            'departure_time'  => ['nullable', 'date_format:H:i,H:i:s'],
            'arrival_date'    => ['nullable', 'date'],
            'arrival_time'    => ['nullable', 'date_format:H:i,H:i:s'],
            'has_transit'     => ['boolean'],
            'transits'        => ['nullable', 'array'],
            'transits.*.at'             => ['nullable', 'string', 'max:100'],
            'transits.*.arrival_date'   => ['nullable', 'date'],
            'transits.*.arrival_time'   => ['nullable', 'date_format:H:i,H:i:s'],
            'transits.*.departure_date' => ['nullable', 'date'],
            'transits.*.departure_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'status'          => ['required', 'in:confirmed,rescheduled,cancelled,flown'],
            'is_purchased'    => ['boolean'],
            'purchase_date'   => ['nullable', 'date'],
            'notes'           => ['nullable', 'string'],
            'attachments'     => ['nullable', 'array'],
            'attachments.*'   => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'free_cancellation_days'       => ['nullable', 'integer', 'min:0'],
            'partial_cancellation_days'    => ['nullable', 'integer', 'min:0'],
            'partial_cancellation_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'no_refund_hours'              => ['nullable', 'integer', 'min:0'],
        ], [], $this->fieldNames());

        $data['passenger_email'] = $data['passenger_email'] ?? '';

        if ($request->hasFile('attachments')) {
            Storage::disk('public')->delete($airlineTicket->attachmentPaths());

            $storedPaths = collect($request->file('attachments'))
                ->map(fn ($file) => $file->store('airline-tickets/attachments', 'public'))
                ->values()
                ->all();

            $data['attachment_paths'] = $storedPaths;
            $data['attachment_path'] = $storedPaths[0] ?? null;
        }

        unset($data['attachments']);

        $legs = $this->legsFrom($data, $airlineTicket);
        $data = $this->withFirstLeg($data, $legs);

        DB::transaction(function () use ($airlineTicket, $data, $legs) {
            if ($this->invoiceNumberFor($airlineTicket)) {
                unset($data['total_amount']);
            }

            $airlineTicket->update($data);
            $airlineTicket->syncLegs($legs);

            app(PassengerClientSync::class)->sync($airlineTicket);
        });

        return redirect()->route('airline-tickets.show', $airlineTicket)
            ->with('success', 'Ticket updated successfully.');
    }

    public function destroy(AirlineTicket $airlineTicket): RedirectResponse
    {
        $sourceType = $airlineTicket->getMorphClass();
        $hasAccountingHistory = InvoiceItem::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $airlineTicket->id)
            ->exists()
            || CreditNoteItem::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $airlineTicket->id)
                ->exists()
            || Payment::query()
                ->where('payable_type', $sourceType)
                ->where('payable_id', $airlineTicket->id)
                ->exists()
            || SupplierPayment::query()
                ->where('payable_type', $sourceType)
                ->where('payable_id', $airlineTicket->id)
                ->exists();

        if ($hasAccountingHistory) {
            throw ValidationException::withMessages([
                'airline_ticket' => 'This ticket cannot be deleted because it already has invoice, payment, refund, or supplier-payment history.',
            ]);
        }

        $airlineTicket->delete();

        return redirect()->route('airline-tickets.index')
            ->with('success', 'Ticket deleted successfully.');
    }

    /** 10:30:00 from the database reads as 10:30 in an email. */
    private function clockTime(?string $time): ?string
    {
        return $time ? substr($time, 0, 5) : null;
    }

    /** The invoice that bills this ticket, if any — once invoiced it owns the price. */
    private function invoiceNumberFor(AirlineTicket $ticket): ?string
    {
        return \App\Models\InvoiceItem::query()
            ->where('source_type', $ticket->getMorphClass())
            ->where('source_id', $ticket->getKey())
            ->with('invoice:id,invoice_no')
            ->first()?->invoice?->invoice_no;
    }

    /** How the form's fields are named back to the operator in error messages. */
    /**
     * The itinerary a request describes. A form that knows about segments
     * sends them; anything older sends one route on the ticket, which is the
     * same journey with a single segment.
     *
     * @param  array<string, mixed> $data
     * @return array<int, array<string, mixed>>
     */
    private function legsFrom(array $data, ?AirlineTicket $existing = null): array
    {
        if (! empty($data['legs'])) {
            $legs = array_values($data['legs']);
            $this->assertLegsRunInOrder($legs);

            return $legs;
        }

        return [[
            'airline_name'   => $data['airline_name'] ?? $existing?->airline_name,
            'flight_number'  => $data['flight_number'] ?? $existing?->flight_number,
            'ticket_class'   => $data['ticket_class'] ?? null,
            'origin'         => $data['origin'] ?? $existing?->origin,
            'destination'    => $data['destination'] ?? $existing?->destination,
            'departure_terminal' => $data['terminal'] ?? null,
            'departure_gate' => $data['gate'] ?? null,
            'departure_date' => $data['flight_date'] ?? null,
            'departure_time' => $data['departure_time'] ?? null,
            'arrival_date'   => $data['arrival_date'] ?? null,
            'arrival_time'   => $data['arrival_time'] ?? null,
            'has_transit'    => $data['has_transit'] ?? false,
            'transits'       => $data['transits'] ?? [],
        ]];
    }

    /**
     * Copy the first segment onto the ticket's own columns, so a ticket is
     * created with the route its lists and reports expect to read.
     *
     * @param  array<string, mixed> $data
     * @param  array<int, array<string, mixed>> $legs
     * @return array<string, mixed>
     */
    private function withFirstLeg(array $data, array $legs): array
    {
        unset($data['legs'], $data['trip_type']);

        $first = $legs[0] ?? null;

        if (! $first) {
            return $data;
        }

        $data['origin']         = $first['origin'] ?? ($data['origin'] ?? null);
        $data['destination']    = $first['destination'] ?? ($data['destination'] ?? null);
        $data['flight_date']    = $first['departure_date'] ?? ($data['flight_date'] ?? null);
        $data['departure_time'] = $first['departure_time'] ?? null;
        $data['arrival_date']   = $first['arrival_date'] ?? null;
        $data['arrival_time']   = $first['arrival_time'] ?? null;
        $data['has_transit']    = (bool) ($first['has_transit'] ?? false);
        $data['transits']       = $first['transits'] ?? [];
        $data['terminal']       = $first['departure_terminal'] ?? ($data['terminal'] ?? null);
        $data['gate']           = $first['departure_gate'] ?? ($data['gate'] ?? null);

        return $data;
    }

    /**
     * A passenger cannot leave on the next flight before the previous one has
     * left. Dates out of order are nearly always a typo, so refuse them here
     * rather than print an impossible itinerary.
     *
     * @param array<int, array<string, mixed>> $legs
     */
    private function assertLegsRunInOrder(array $legs): void
    {
        $moment = static function (?string $date, ?string $time): ?Carbon {
            if (! $date) {
                return null;
            }

            return Carbon::parse(Carbon::parse($date)->toDateString() . ' ' . (substr((string) $time, 0, 5) ?: '00:00'));
        };

        foreach ($legs as $index => $leg) {
            if ($index === 0) {
                continue;
            }

            $previous  = $legs[$index - 1];
            $departure = $moment($leg['departure_date'] ?? null, $leg['departure_time'] ?? null);

            if (! $departure) {
                continue;
            }

            // The passenger must still be on the ground when the next flight
            // leaves: compare against the landing, and only fall back to the
            // take-off when nobody said when the previous flight lands.
            $lands = $moment($previous['arrival_date'] ?? null, $previous['arrival_time'] ?? null);

            if ($lands && $departure->lt($lands)) {
                throw ValidationException::withMessages([
                    'legs.' . $index . '.departure_date' => 'Flight ' . ($index + 1) . ' leaves '
                        . $departure->format('d M Y H:i') . ', before flight ' . $index . ' lands at '
                        . $lands->format('d M Y H:i') . '.',
                ]);
            }

            $takesOff = $moment($previous['departure_date'] ?? null, $previous['departure_time'] ?? null);

            if (! $lands && $takesOff && $departure->lt($takesOff)) {
                throw ValidationException::withMessages([
                    'legs.' . $index . '.departure_date' => 'Flight ' . ($index + 1)
                        . ' cannot depart before flight ' . $index . ' does.',
                ]);
            }
        }
    }

    /**
     * The journey as the screens want to read it: every segment in order, each
     * one carrying the wait before the flight that follows it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function itineraryFor(AirlineTicket $ticket): array
    {
        $legs = $ticket->itinerary()->values();

        return $legs->map(function ($leg, $index) use ($legs) {
            $row = $leg->toArray();
            $row['connection'] = $leg->connectionAfter($legs->get($index + 1));

            return $row;
        })->all();
    }

    private function fieldNames(): array
    {
        return [
            'additional_passengers.*.passenger_name'  => 'passenger #:position name',
            'additional_passengers.*.passport_number' => 'passenger #:position passport number',
            'additional_passengers.*.ticket_number'   => 'passenger #:position ticket number',
            'transits.*.at'             => 'transit #:position airport',
            'transits.*.arrival_date'   => 'transit #:position arrival date',
            'transits.*.arrival_time'   => 'transit #:position arrival time',
            'transits.*.departure_date' => 'transit #:position departure date',
            'transits.*.departure_time' => 'transit #:position departure time',
        ];
    }

    public function reschedule(Request $request, AirlineTicket $airlineTicket): RedirectResponse
    {
        $data = $request->validate([
            'new_flight_date' => ['required', 'date'],
            'new_departure_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'new_arrival_date'   => ['nullable', 'date'],
            'new_arrival_time'   => ['nullable', 'date_format:H:i,H:i:s'],
            // Which flight of the journey moved; the outbound unless said otherwise.
            'leg'             => ['nullable', 'integer', 'min:1', 'max:' . AirlineTicket::MAX_LEGS],
            'reason'          => ['nullable', 'string', 'max:1000'],
        ]);

        $sequence = (int) ($data['leg'] ?? 1);
        $leg = $airlineTicket->legs()->where('sequence', $sequence)->first();

        $oldFlight = Carbon::parse($airlineTicket->flight_date)->startOfDay();
        $newFlight = Carbon::parse($data['new_flight_date'])->startOfDay();
        $oldDate   = $oldFlight->format('d M Y');

        // An arrival date typed in wins. Left empty, it moves with the flight, so
        // an overnight arrival stays the same number of days after departure
        // instead of pointing at the old trip.
        $arrivalDate = match (true) {
            ! empty($data['new_arrival_date']) => Carbon::parse($data['new_arrival_date'])->toDateString(),
            (bool) $airlineTicket->arrival_date => Carbon::parse($airlineTicket->arrival_date)
                ->addDays((int) round($oldFlight->diffInDays($newFlight, false)))
                ->toDateString(),
            default => null,
        };

        $leg?->update([
            'departure_date' => $data['new_flight_date'],
            'departure_time' => $data['new_departure_time'] ?? $leg->departure_time,
            'arrival_date'   => $sequence === 1 ? $arrivalDate : ($data['new_arrival_date'] ?? $leg->arrival_date),
            'arrival_time'   => $data['new_arrival_time'] ?? $leg->arrival_time,
        ]);

        // Only the outbound lives on the ticket's own columns; a later flight
        // moving does not change when the journey starts.
        if ($sequence > 1) {
            $airlineTicket->update([
                'status' => 'rescheduled',
                'notes'  => ($data['reason'] ?? null)
                    ? trim(($airlineTicket->notes ? $airlineTicket->notes . "\n" : '') . '[Reschedule flight ' . $sequence . '] ' . $data['reason'])
                    : $airlineTicket->notes,
            ]);

            return redirect()->route('airline-tickets.show', $airlineTicket)
                ->with('success', 'Flight ' . $sequence . ' rescheduled.');
        }

        $airlineTicket->update([
            'original_flight_date' => $airlineTicket->original_flight_date ?? $airlineTicket->flight_date,
            'flight_date'          => $data['new_flight_date'],
            'departure_time'       => $data['new_departure_time'] ?? $airlineTicket->departure_time,
            'arrival_date'         => $arrivalDate,
            'arrival_time'         => $data['new_arrival_time'] ?? $airlineTicket->arrival_time,
            'status'               => 'rescheduled',
            'notes'                => ($data['reason'] ?? null)
                ? trim(($airlineTicket->notes ? $airlineTicket->notes . "\n" : '') . '[Reschedule] ' . $data['reason'])
                : $airlineTicket->notes,
        ]);

        $airlineTicket = $airlineTicket->fresh();
        $newDate = Carbon::parse($airlineTicket->flight_date)->format('d M Y');

        $notified = false;
        $emailRecipients = $this->ticketEmailRecipients($airlineTicket);
        if ($emailRecipients !== []) {
            try {
                Notification::route('mail', $emailRecipients)
                    ->notify(new FlightDateChangedNotification(
                        passengerName:  $airlineTicket->passenger_name,
                        airlineName:    $airlineTicket->airline_name,
                        flightNumber:   $airlineTicket->flight_number,
                        origin:         $airlineTicket->origin,
                        destination:    $airlineTicket->destination,
                        oldDate:        $oldDate,
                        newDate:        $newDate,
                        departureTime:  $this->clockTime($airlineTicket->departure_time),
                        pnr:            $airlineTicket->pnr,
                        ticketNumber:   $airlineTicket->ticket_number,
                        passportNumber: $airlineTicket->passport_number,
                        issueDate:      $airlineTicket->issue_date ? Carbon::parse($airlineTicket->issue_date)->format('d M Y') : null,
                        arrivalDate:    $airlineTicket->arrival_date ? Carbon::parse($airlineTicket->arrival_date)->format('d M Y') : null,
                        arrivalTime:    $this->clockTime($airlineTicket->arrival_time),
                        transits:       $airlineTicket->transits,
                        reservationPnr: $airlineTicket->reservation_pnr,
                        passengers:      $airlineTicket->allPassengers(),
                        attachmentPaths: $airlineTicket->attachmentPaths(),
                        itinerary:       $this->itineraryFor($airlineTicket),
                    ));
                $notified = true;
            } catch (\Throwable $e) {
                \Log::error('Flight reschedule email failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', $notified
            ? 'Flight rescheduled. Notification sent successfully.'
            : 'Flight rescheduled successfully.');
    }

    /**
     * PDF for a single ticket. ?action=download forces download, otherwise streams inline (for printing).
     */
    public function ticketPdf(Request $request, AirlineTicket $airlineTicket)
    {
        $airlineTicket->load('client', 'creator', 'legs');

        $pdf = Pdf::loadView('pdfs.airline_ticket', ['ticket' => $airlineTicket]);
        $fileName = 'ticket-' . ($airlineTicket->pnr ?: $airlineTicket->id) . '.pdf';

        if ($request->query('action') === 'download') {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Export the (filtered) ticket list as excel, pdf (download) or print (inline pdf).
     */
    public function export(Request $request, string $type)
    {
        $tickets = $this->filteredQuery($request)->get();
        $date    = now()->format('Y-m-d');

        if ($type === 'excel') {
            return Excel::download(new AirlineTicketsExport($tickets), "airline-tickets-{$date}.xlsx");
        }

        $pdf = Pdf::loadView('pdfs.airline_tickets_list', [
            'tickets' => $tickets,
            'filters' => $request->only(['search', 'status']),
        ]);

        if ($type === 'print') {
            return $pdf->stream("airline-tickets-{$date}.pdf");
        }

        return $pdf->download("airline-tickets-{$date}.pdf");
    }

    private function filteredQuery(Request $request)
    {
        $query = AirlineTicket::query()
            ->with(['client', 'legs:id,airline_ticket_id,sequence,origin,destination'])
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('passenger_name', 'like', "%{$search}%")
                    ->orWhere('passenger_email', 'like', "%{$search}%")
                    ->orWhere('flight_number', 'like', "%{$search}%")
                    ->orWhere('pnr', 'like', "%{$search}%")
                    ->orWhere('ticket_number', 'like', "%{$search}%")
                    ->orWhere('airline_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return $query;
    }

    private function ticketEmailRecipients(AirlineTicket $ticket): array
    {
        return array_values(array_unique(array_filter([
            $ticket->passenger_email,
            $ticket->secondary_email,
        ])));
    }

    private function appendTicketAttachmentMetadata(AirlineTicket $ticket): void
    {
        $attachments = collect($ticket->attachmentPaths())
            ->map(fn (string $path) => [
                'name' => basename($path),
                'url' => Storage::disk('public')->url($path),
            ])
            ->values()
            ->all();

        $ticket->setAttribute('attachments', $attachments);
        $ticket->setAttribute('attachment_url', $attachments[0]['url'] ?? null);
        $ticket->setAttribute('attachment_name', $attachments[0]['name'] ?? null);
    }
}
