<?php

namespace App\Services;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\CreditNoteItem;
use App\Models\InvoiceItem;
use App\Models\OtherService;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One place that knows every billable account a client can hold, so the
 * payments page and invoicing agree on what a client owes and has paid.
 */
class ClientAccountSummary
{
    /**
     * Every billable client account, keyed by category.
     *
     * @var array<string, array<string, mixed>>
     */
    public const CATEGORIES = [
        'visa_processing' => [
            'label' => 'Visa Processing',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Visa Processing Fee',
            'relation' => 'visaApplications',
            'model' => VisaApplication::class,
            'slug' => 'visas',
            'cost' => 'purchase_price',
            'icon' => 'passport',
            'color' => 'violet',
        ],
        'hotel_booking' => [
            'label' => 'Hotel Booking',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Hotel Booking Commission',
            'relation' => 'hotelBookings',
            'model' => HotelBooking::class,
            'slug' => 'hotel-bookings',
            'cost' => 'purchase_price',
            'icon' => 'hotel',
            'color' => 'teal',
        ],
        'transport' => [
            'label' => 'Transport',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Transport Service Charge',
            'relation' => 'transportBookings',
            'model' => TransportBooking::class,
            'slug' => 'transport-bookings',
            'cost' => 'purchase_price',
            'icon' => 'van-shuttle',
            'color' => 'amber',
        ],
        'tour_packages' => [
            'label' => 'Tour Packages',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Tour Package Sale - Outbound',
            'relation' => 'tourPackages',
            'model' => TourPackage::class,
            'slug' => 'tour-packages',
            'cost' => 'purchase_price',
            'icon' => 'umbrella-beach',
            'color' => 'rose',
        ],
        'others' => [
            'label' => 'Others',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Miscellaneous Service Income',
            'relation' => 'otherServices',
            'model' => OtherService::class,
            'slug' => 'other-services',
            'cost' => 'purchase_price',
            'icon' => 'screwdriver-wrench',
            'color' => 'indigo',
        ],
        'air_ticketing' => [
            'label' => 'Air Ticketing',
            // Where this module's sales land in the profit and loss.
            'income_head' => 'Air Ticket Service Charge',
            'relation' => 'airlineTickets',
            'model' => AirlineTicket::class,
            'slug' => 'airline-tickets',
            'cost' => 'cost_amount',
            'icon' => 'plane-departure',
            'color' => 'sky',
        ],
    ];

    /**
     * Clients who actually hold an account — a booking in their own name, an
     * invoice, a recorded payment or a fee.
     *
     * Someone who merely travels on another person's booking (an extra
     * passenger on a PNR) is a traveller, not a payer: nothing is owed in
     * their name, so they must not appear as somewhere money can be collected.
     * The test is derived rather than a stored flag, so the moment such a
     * person books in their own name they become a payer on their own.
     */
    public function payerQuery(): Builder
    {
        return Client::query()->where(function (Builder $query) {
            foreach (self::CATEGORIES as $category) {
                $query->orHas($category['relation']);
            }

            $query->orHas('invoices')
                ->orHas('payments')
                ->orWhere('total_fee', '>', 0);
        });
    }

    /**
     * Eager-load paths that cover every category's records and their payments.
     *
     * @return array<int, string>
     */
    public function relations(string $suffix = '.payments'): array
    {
        return array_map(
            fn (array $category) => $category['relation'] . $suffix,
            array_values(self::CATEGORIES)
        );
    }

    /**
     * What a booking is actually owed.
     *
     * Once an invoice bills a booking, the invoice sets the price: a discount
     * given there is a discount on what the customer must pay. The collection
     * screens therefore ask for the invoiced figure, not the booking's own
     * fare, so the two documents can never drift apart.
     *
     * @return array{fare: float, invoiced: ?float, discount: float, payable: float, paid: float, due: float, credit: float, invoice_no: ?string}
     */
    public function balanceFor(Model $booking): array
    {
        $lines = InvoiceItem::query()
            ->where('source_type', $booking->getMorphClass())
            ->where('source_id', $booking->getKey())
            ->with('invoice:id,invoice_no')
            ->get();

        $credited = (float) CreditNoteItem::query()
            ->where('source_type', $booking->getMorphClass())
            ->where('source_id', $booking->getKey())
            ->sum('credit_amount');

        return $this->computeBalance($booking, $lines, $credited);
    }

    /**
     * balanceFor() for many bookings of one type at once, keyed by booking id.
     * Reads invoice lines and credits in one query each instead of two per
     * booking. Eager-load `payments` on the bookings before calling.
     *
     * @param  Collection<int, Model>  $bookings
     * @return array<int|string, array<string, mixed>>
     */
    public function balancesFor(Collection $bookings): array
    {
        if ($bookings->isEmpty()) {
            return [];
        }

        $type = $bookings->first()->getMorphClass();
        $ids  = $bookings->map(fn (Model $booking) => $booking->getKey())->all();

        $linesByBooking = InvoiceItem::query()
            ->where('source_type', $type)
            ->whereIn('source_id', $ids)
            ->with('invoice:id,invoice_no')
            ->get()
            ->groupBy('source_id');

        $creditedByBooking = CreditNoteItem::query()
            ->where('source_type', $type)
            ->whereIn('source_id', $ids)
            ->get(['source_id', 'credit_amount'])
            ->groupBy('source_id')
            ->map(fn (Collection $items) => (float) $items->sum('credit_amount'));

        return $bookings->mapWithKeys(fn (Model $booking) => [
            $booking->getKey() => $this->computeBalance(
                $booking,
                $linesByBooking->get($booking->getKey(), collect()),
                $creditedByBooking->get($booking->getKey(), 0.0),
            ),
        ])->all();
    }

    private function computeBalance(Model $booking, Collection $lines, float $credited): array
    {
        $fare = round((float) ($booking->total_amount ?? 0), 2);

        // VAT charged on top of the price. Only air tickets carry a rate; an
        // invoice line already includes its VAT, so this matters before invoicing.
        $vatRate   = round((float) ($booking->getAttribute('vat_rate') ?? 0), 2);
        $vatAmount = round($fare * $vatRate / 100, 2);
        $fareWithVat = round($fare + $vatAmount, 2);

        // Credit given back on this booking is no longer payable; a retained
        // cancellation charge still is, so only the credited part comes off.
        $credited = round($credited, 2);

        $invoiced = $lines->isEmpty()
            ? null
            : round(max(0, (float) $lines->sum('line_total') - $credited), 2);

        $payable = $invoiced ?? $fareWithVat;

        $payments = $booking->relationLoaded('payments') ? $booking->payments : $booking->payments()->get();
        $paid     = round(max(0, $this->netPaid($payments)), 2);

        return [
            'fare'       => $fare,
            'vat_rate'   => $vatRate,
            'vat_amount' => $vatAmount,
            'fare_with_vat' => $fareWithVat,
            'invoiced'   => $invoiced,
            'credited'   => $credited,
            'discount'   => $invoiced === null ? 0.0 : round(max(0, $fareWithVat - $invoiced - $credited), 2),
            'payable'    => $payable,
            'paid'       => $paid,
            'due'        => round(max(0, $payable - $paid), 2),
            'credit'     => round(max(0, $paid - $payable), 2),
            'invoice_no' => $lines->first()?->invoice?->invoice_no,
        ];
    }

    /**
     * Every booking this client holds, flattened and ready to become invoice
     * lines. Settled and already-invoiced bookings are included but flagged,
     * so the operator can see them and decide rather than billing twice.
     *
     * @param int|null $exceptInvoiceId ignore lines on this invoice, so the
     *                                  invoice being edited does not report
     *                                  its own bookings as already billed.
     * @return array<int, array<string, mixed>>
     */
    public function billableRecords(Client $client, ?int $exceptInvoiceId = null): array
    {
        $client->loadMissing($this->relations());

        $rows = [];

        foreach (self::CATEGORIES as $key => $config) {
            foreach ($client->getRelation($config['relation']) as $record) {
                $balance = $this->balanceFor($record);
                $total   = $balance['payable'];
                $paid    = $balance['paid'];

                $rows[] = [
                    'key'            => $key,
                    'id'             => $record->getKey(),
                    'source_type'    => $record->getMorphClass(),
                    'source_id'      => $record->getKey(),
                    'category_label' => $config['label'],
                    'icon'           => $config['icon'],
                    'name'           => $this->recordName($record, $key),
                    'detail'         => $this->recordDetail($record, $key),
                    'booking_ref'    => $this->bookingRef($record, $key),
                    'description'    => $this->invoiceDescription($record, $key, $config['label']),
                    // The head this sale earns under, so the invoice line
                    // arrives already classified.
                    'income_head'    => $config['income_head'],
                    'show_url'       => '/' . $config['slug'] . '/' . $record->getKey(),
                    'fare_amount'    => $balance['fare'],
                    // What an invoice line should carry: the net price and its VAT rate.
                    'unit_price'     => $balance['fare'],
                    'vat_rate'       => $balance['vat_rate'],
                    'discount_amount' => $balance['discount'],
                    'total_amount'   => $total,
                    'paid_amount'    => $paid,
                    'due_amount'     => $balance['due'],
                    'credit_amount'  => $balance['credit'],
                    'is_settled'     => $total > 0 && $paid + 0.01 >= $total,
                ];
            }
        }

        return $this->markInvoiced($rows, $exceptInvoiceId);
    }

    /**
     * Morph aliases an invoice line is allowed to point at. Aliases, not class
     * names, so a line matches the payable_type that payments already use.
     *
     * @return array<int, string>
     */
    public static function sourceTypes(): array
    {
        return array_map(
            fn (array $category) => (new $category['model'])->getMorphClass(),
            array_values(self::CATEGORIES)
        );
    }

    /**
     * Tag each row with the invoices that already bill it.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function markInvoiced(array $rows, ?int $exceptInvoiceId): array
    {
        if ($rows === []) {
            return $rows;
        }

        $lines = InvoiceItem::query()
            ->whereIn('source_type', array_unique(array_column($rows, 'source_type')))
            ->whereIn('source_id', array_unique(array_column($rows, 'source_id')))
            ->when($exceptInvoiceId, fn ($query) => $query->where('invoice_id', '!=', $exceptInvoiceId))
            ->with('invoice:id,invoice_no')
            ->get()
            ->groupBy(fn (InvoiceItem $item) => $item->source_type . '#' . $item->source_id);

        return array_map(function (array $row) use ($lines) {
            $matches = $lines->get($row['source_type'] . '#' . $row['source_id']);

            $row['invoices'] = $matches
                ? $matches->map(fn (InvoiceItem $item) => [
                    'id'         => $item->invoice_id,
                    'invoice_no' => $item->invoice?->invoice_no,
                ])->unique('id')->values()->all()
                : [];

            $row['is_invoiced'] = $row['invoices'] !== [];

            return $row;
        }, $rows);
    }

    /**
     * The line of text that goes onto an invoice item.
     */
    public function invoiceDescription(Model $record, string $key, string $categoryLabel): string
    {
        $detail = $this->recordDetail($record, $key);
        $ref    = $this->bookingRef($record, $key);

        $text = $categoryLabel . ' — ' . $this->recordName($record, $key);

        if ($detail !== '') {
            $text .= ' · ' . $detail;
        }

        if ($ref !== '') {
            $text .= ' (' . $ref . ')';
        }

        return mb_substr($text, 0, 255);
    }

    public function bookingRef(Model $record, string $key): string
    {
        if ($key !== 'air_ticketing') {
            return (string) $record->booking_ref;
        }

        return (string) ($record->ticket_number
            ?: ($record->pnr ? 'PNR ' . $record->pnr : 'Ticket #' . $record->getKey()));
    }

    public function recordName(Model $record, string $key): string
    {
        return match ($key) {
            'visa_processing' => (string) ($record->applicant_name ?: 'Visa Applicant'),
            'hotel_booking' => (string) ($record->guest_name ?: 'Hotel Guest'),
            'transport' => (string) ($record->passenger_name ?: 'Transport Passenger'),
            'tour_packages' => (string) ($record->lead_traveller_name ?: 'Tour Traveller'),
            'others' => trim((string) ($record->customer_name ?: 'Customer') . ($record->service_name ? ' · ' . $record->service_name : '')),
            'air_ticketing' => (string) ($record->passenger_name ?: 'Air Ticket Passenger'),
            default => 'Client Account',
        };
    }

    public function recordDetail(Model $record, string $key): string
    {
        return match ($key) {
            'visa_processing' => implode(' · ', array_filter([$record->destination_country, $record->visa_type])),
            'hotel_booking' => implode(' · ', array_filter([$record->hotel_name, $record->city, $record->country])),
            'transport' => implode(' → ', array_filter([$record->pickup_location, $record->dropoff_location])),
            'tour_packages' => implode(' · ', array_filter([$record->package_name, $record->destination_country])),
            'others' => (string) ($record->service_category ?: 'Other service'),
            'air_ticketing' => implode(' · ', array_filter([
                $record->airline_name,
                $record->flight_number,
                $record->origin && $record->destination ? $record->origin . ' → ' . $record->destination : null,
            ])),
            default => '',
        };
    }

    public function paymentStatus(float $totalAmount, float $paidAmount): string
    {
        return match (true) {
            $paidAmount <= 0 => 'unpaid',
            $paidAmount + 0.01 < $totalAmount => 'partial',
            default => 'paid',
        };
    }

    public function netPaid(Collection $payments): float
    {
        return (float) $payments->where('type', 'payment')->sum('amount')
            - (float) $payments->where('type', 'refund')->sum('amount');
    }
}
