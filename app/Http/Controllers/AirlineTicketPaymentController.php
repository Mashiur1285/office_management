<?php

namespace App\Http\Controllers;

use App\Models\AirlineTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\BookingPricing;
use App\Services\ClientAccountSummary;
use App\Services\InvoicePaymentSync;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AirlineTicketPaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $ticketModels = AirlineTicket::query()
            ->with(['client', 'payments:id,payable_type,payable_id,type,amount'])
            ->latest()
            ->get();

        // Due and paid for every ticket, so the picker can show who still owes.
        $balances = app(ClientAccountSummary::class)->balancesFor($ticketModels);

        $tickets = $ticketModels->map(fn (AirlineTicket $ticket) => [
            'id' => $ticket->id,
            'label' => $ticket->passenger_name,
            'passenger_name' => $ticket->passenger_name,
            'passenger_phone' => $ticket->passenger_phone,
            'passenger_email' => $ticket->passenger_email,
            'flight_number' => $ticket->flight_number,
            'airline_name' => $ticket->airline_name,
            'pnr' => $ticket->pnr,
            'ticket_number' => $ticket->ticket_number,
            'client_name' => $ticket->client?->name,
            'payable_amount' => $balances[$ticket->id]['payable'],
            'paid_amount' => $balances[$ticket->id]['paid'],
            'due_amount' => $balances[$ticket->id]['due'],
            'credited_amount' => $balances[$ticket->id]['credited'],
            'is_invoiced' => $balances[$ticket->id]['invoiced'] !== null,
        ]);

        $selectedTicket = null;
        $selectedTicketId = $request->integer('ticket_id');

        if ($selectedTicketId) {
            $ticket = AirlineTicket::with(['client', 'payments.creator'])
                ->find($selectedTicketId);

            if ($ticket) {
                $selectedTicket = $this->buildSelectedTicketPayload($ticket);
            }
        }

        return Inertia::render('AirlineTickets/Payments', [
            'tickets' => $tickets,
            'selectedTicket' => $selectedTicket,
            'selectedTicketId' => $selectedTicketId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'airline_ticket_id' => ['required', 'exists:airline_tickets,id'],
            // Price and cost are set here until the ticket is invoiced; after
            // that the invoice decides what is owed and these are ignored.
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'cost_amount' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            // 0 saves the price only and leaves the full amount due.
            'amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount    = (float) ($data['amount'] ?? 0);
        $ticket = DB::transaction(function () use ($data, $amount) {
            $ticket = AirlineTicket::query()
                ->with('payments')
                ->lockForUpdate()
                ->findOrFail($data['airline_ticket_id']);
            $balance = app(ClientAccountSummary::class)->balanceFor($ticket);

            // The ticket owns its price, before and after invoicing. An invoice
            // that already bills it follows the correction made here.
            $pricing = array_filter([
                'total_amount' => $data['total_amount'] ?? null,
                'cost_amount'  => $data['cost_amount'] ?? null,
                'vat_rate'     => $data['vat_rate'] ?? null,
            ], fn ($value) => $value !== null && $value !== '');

            if ($amount <= 0 && $pricing === []) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter the amount being paid, or set the ticket price.',
                ]);
            }

            if ($pricing !== []) {
                $creditBefore = $balance['credit'];

                $ticket->forceFill(array_map('floatval', $pricing))->save();
                app(BookingPricing::class)->syncInvoiceLines($ticket, (float) $balance['fare']);
                $balance = app(ClientAccountSummary::class)->balanceFor($ticket->refresh()->load('payments'));

                // A price below what was already collected would leave the
                // customer overpaid; refunds go through a credit note instead.
                if ($balance['credit'] > $creditBefore) {
                    throw ValidationException::withMessages([
                        'total_amount' => 'Ticket price cannot be lower than the '
                            . number_format($balance['paid'], 2) . ' already collected.',
                    ]);
                }
            }

            // No money taken: the price is saved and the full amount stays due.
            if ($amount <= 0) {
                app(InvoicePaymentSync::class)->syncForBooking($ticket);

                return $ticket;
            }

            $dueBefore = $balance['due'];

            if ($dueBefore <= 0) {
                if ($balance['credited'] > 0) {
                    $message = 'Invoice ' . $balance['invoice_no'] . ' was credited back to the customer, so nothing can be collected on this ticket.';
                } elseif ($balance['payable'] <= 0 && $balance['paid'] <= 0) {
                    // Nothing was ever billed — the ticket simply has no price yet.
                    $message = 'Set the ticket price first — this ticket has nothing to collect against.';
                } else {
                    $message = 'This ticket has no due amount left to collect.';
                }

                throw ValidationException::withMessages(['amount' => $message]);
            }

            if (round($amount, 2) > round($dueBefore, 2)) {
                $message = 'Payment amount cannot be greater than the current due of ' . number_format($dueBefore, 2) . '.';

                if ($balance['discount'] > 0) {
                    $message .= ' Invoice ' . $balance['invoice_no'] . ' discounted this booking by '
                        . number_format($balance['discount'], 2) . '.';
                }

                throw ValidationException::withMessages(['amount' => $message]);
            }

            $ticket->payments()->create([
                'type' => 'payment',
                'source' => 'client',
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            app(InvoicePaymentSync::class)->syncForBooking($ticket);

            return $ticket;
        });

        $left = app(ClientAccountSummary::class)->balanceFor($ticket->refresh())['due'];

        if ($amount <= 0) {
            return redirect()
                ->route('airline-tickets.payments.index', ['ticket_id' => $ticket->id])
                ->with('success', sprintf(
                    'Price saved for %s. No payment recorded — %s is due.',
                    $ticket->passenger_name,
                    number_format($left, 2),
                ));
        }

        return redirect()
            ->route('airline-tickets.payments.index', ['ticket_id' => $ticket->id])
            ->with('success', sprintf(
                '%s received from %s. %s',
                number_format($amount, 2),
                $ticket->passenger_name,
                $left > 0
                    ? number_format($left, 2) . ' still due on this ticket.'
                    : 'This ticket is now fully paid.'
            ));
    }

    private function buildSelectedTicketPayload(AirlineTicket $ticket): array
    {
        $payments = $ticket->payments
            ->where('type', 'payment')
            ->sortBy('payment_date')
            ->values();

        $balance = app(ClientAccountSummary::class)->balanceFor($ticket);
        $totalAmount = $balance['payable'];
        $runningPaid = 0.0;

        $paymentHistory = $payments->map(function ($payment, $index) use (&$runningPaid, $totalAmount) {
            $previousDue = max(0, $totalAmount - $runningPaid);
            $runningPaid += (float) $payment->amount;

            return [
                'id' => $payment->id,
                'sequence' => $index + 1,
                'payment_date' => $payment->payment_date?->format('Y-m-d'),
                'amount' => (float) $payment->amount,
                'payment_method' => $payment->payment_method,
                'notes' => $payment->notes,
                'previous_due' => $previousDue,
                'remaining_due' => max(0, $totalAmount - $runningPaid),
                'created_by' => $payment->creator?->name,
            ];
        })->all();

        return [
            'id' => $ticket->id,
            'passenger_name' => $ticket->passenger_name,
            'passenger_phone' => $ticket->passenger_phone,
            'passenger_email' => $ticket->passenger_email,
            'secondary_email' => $ticket->secondary_email,
            'passport_number' => $ticket->passport_number,
            'airline_name' => $ticket->airline_name,
            'flight_number' => $ticket->flight_number,
            'pnr' => $ticket->pnr,
            'reservation_pnr' => $ticket->reservation_pnr,
            'ticket_number' => $ticket->ticket_number,
            'origin' => $ticket->origin,
            'destination' => $ticket->destination,
            'flight_date' => optional($ticket->flight_date)?->format('Y-m-d'),
            'status' => $ticket->status,
            'client_name' => $ticket->client?->name,
            'additional_passengers' => $ticket->additional_passengers ?? [],
            'passengers' => $ticket->allPassengers(),
            'total_amount' => $totalAmount,
            'fare_amount' => $balance['fare'],
            'vat_rate' => $balance['vat_rate'],
            'vat_amount' => $balance['vat_amount'],
            'fare_with_vat' => $balance['fare_with_vat'],
            'invoiced_amount' => $balance['invoiced'],
            'discount_amount' => $balance['discount'],
            'invoice_no' => $balance['invoice_no'],
            'cost_amount' => (float) ($ticket->cost_amount ?? 0),
            'paid_amount' => $balance['paid'],
            'due_amount' => $balance['due'],
            'credit_amount' => $balance['credit'],
            'credited_amount' => $balance['credited'],
            'payment_history' => $paymentHistory,
        ];
    }
}
