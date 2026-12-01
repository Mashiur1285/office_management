<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\InvoiceItem;
use App\Services\ClientAccountSummary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Sales that never reached the books.
 *
 * Revenue and cost are posted when an invoice is raised, so a booking nobody
 * invoiced is money the accounts cannot see. This lists them, rather than
 * quietly posting them from a second place — one sale, one source of truth.
 */
class UninvoicedBookingsReportController extends Controller
{
    public function __construct(private readonly ClientAccountSummary $summary)
    {
    }

    public function index(Request $request)
    {
        $rows = $this->uninvoiced($request);

        return Inertia::render('Reports/UninvoicedBookings/Index', [
            'bookings' => $rows,
            'summary'  => [
                'count'  => count($rows),
                'value'  => round(array_sum(array_column($rows, 'total_amount')), 2),
                'cost'   => round(array_sum(array_column($rows, 'cost_amount')), 2),
                'margin' => round(array_sum(array_column($rows, 'margin_amount')), 2),
            ],
            'filters' => [
                'from'   => $request->input('from'),
                'to'     => $request->input('to'),
                'module' => $request->input('module'),
            ],
            'moduleOptions' => collect(ClientAccountSummary::CATEGORIES)
                ->map(fn (array $category, string $key) => ['value' => $key, 'label' => $category['label']])
                ->values()
                ->all(),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function uninvoiced(Request $request): array
    {
        $from   = $request->input('from');
        $to     = $request->input('to');
        $module = $request->input('module');

        $rows = [];

        foreach (ClientAccountSummary::CATEGORIES as $key => $category) {
            if ($module && $module !== $key) {
                continue;
            }

            /** @var class-string<Model> $modelClass */
            $modelClass = $category['model'];
            $morph      = (new $modelClass)->getMorphClass();

            $invoiced = InvoiceItem::query()
                ->where('source_type', $morph)
                ->whereNotNull('source_id')
                ->distinct()
                ->pluck('source_id');

            $records = $modelClass::query()
                ->with('client:id,name,mobile')
                ->whereNotIn('id', $invoiced)
                ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
                ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
                ->get();

            foreach ($records as $record) {
                $total = round((float) ($record->total_amount ?? 0), 2);

                // A booking with no value is nothing for the books to miss.
                if ($total <= 0 || $record->status === 'cancelled') {
                    continue;
                }

                $cost = round((float) ($record->{$category['cost']} ?? 0), 2);

                $rows[] = [
                    'key'            => $key,
                    'id'             => $record->getKey(),
                    'module_label'   => $category['label'],
                    'icon'           => $category['icon'],
                    'client_id'      => $record->client_id,
                    'client_name'    => $record->client?->name ?? $this->summary->recordName($record, $key),
                    'name'           => $this->summary->recordName($record, $key),
                    'detail'         => $this->summary->recordDetail($record, $key),
                    'booking_ref'    => $this->summary->bookingRef($record, $key),
                    'booked_on'      => $record->created_at?->format('Y-m-d'),
                    'status'         => $record->status,
                    'total_amount'   => $total,
                    'cost_amount'    => $cost,
                    'margin_amount'  => round($total - $cost, 2),
                    'show_url'       => '/' . $category['slug'] . '/' . $record->getKey(),
                    'invoice_url'    => $record->client_id ? '/invoices/create' : null,
                ];
            }
        }

        usort($rows, fn (array $a, array $b) => $b['total_amount'] <=> $a['total_amount']);

        return $rows;
    }
}
