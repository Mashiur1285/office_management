<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CreditNoteItem;
use App\Models\InvoiceItem;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\Payment;
use App\Services\ClientAccountSummary;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\VisaApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;

class PaymentLedgerReportController extends Controller
{
    /**
     * These are the customer-facing modules that use the shared payment
     * ledger. Keeping the allow-list here prevents unrelated polymorphic
     * records (VAT, expenses, invoices, etc.) from appearing as booking dues.
     */
    private const MODULES = [
        'client-accounts' => [
            'label' => 'Client Account',
            'class' => Client::class,
            'has_client_relation' => false,
            'search_columns' => [
                'name', 'mobile', 'email', 'passport_number', 'organization_name',
            ],
        ],
        'air-ticketing' => [
            'label' => 'Air Ticketing',
            'class' => AirlineTicket::class,
            'has_client_relation' => true,
            'search_columns' => [
                'passenger_name', 'passenger_phone', 'passenger_email',
                'passport_number', 'airline_name', 'flight_number', 'pnr',
                'reservation_pnr', 'ticket_number', 'origin', 'destination',
            ],
        ],
        'visas' => [
            'label' => 'Visa Processing',
            'class' => VisaApplication::class,
            'has_client_relation' => true,
            'search_columns' => [
                'booking_ref', 'applicant_name', 'applicant_phone', 'applicant_email',
                'passport_number', 'destination_country', 'visa_number',
            ],
        ],
        'hotel-bookings' => [
            'label' => 'Hotel Booking',
            'class' => HotelBooking::class,
            'has_client_relation' => true,
            'search_columns' => [
                'booking_ref', 'guest_name', 'guest_phone', 'guest_email',
                'hotel_name', 'city', 'country', 'confirmation_no',
            ],
        ],
        'transport-bookings' => [
            'label' => 'Transport',
            'class' => TransportBooking::class,
            'has_client_relation' => true,
            'search_columns' => [
                'booking_ref', 'passenger_name', 'passenger_phone', 'passenger_email',
                'pickup_location', 'dropoff_location', 'vehicle_number',
                'driver_name', 'flight_number',
            ],
        ],
        'tour-packages' => [
            'label' => 'Tour Packages',
            'class' => TourPackage::class,
            'has_client_relation' => true,
            'search_columns' => [
                'booking_ref', 'lead_traveller_name', 'lead_traveller_phone',
                'lead_traveller_email', 'package_name', 'package_code',
                'destination_country', 'destination_cities',
            ],
        ],
        'other-services' => [
            'label' => 'Others',
            'class' => OtherService::class,
            'has_client_relation' => true,
            'search_columns' => [
                'booking_ref', 'service_name', 'customer_name', 'customer_phone',
                'customer_email', 'passport_number', 'institution_name',
                'course_name', 'destination_country', 'application_id',
            ],
        ],
    ];

    private const PAYMENT_METHODS = [
        'Cash',
        'Card',
        'Bank',
        'Bank Transfer',
        'bKash',
        'Nagad',
        'Rocket',
        'Upay',
        'Cheque',
        'Adjustment',
        'Other',
    ];

    private const REPORTS = [
        'ledger' => [
            'title' => 'Payment Ledger',
            'subtitle' => 'Chronological audit trail of every payment and refund.',
            'path' => '/reports/payment-ledger',
            'file' => 'payment_ledger',
        ],
        'methods' => [
            'title' => 'Payment Method Report',
            'subtitle' => 'Cash, Card, bank and mobile financial service collections.',
            'path' => '/reports/payment-methods',
            'file' => 'payment_method_report',
        ],
        'dues' => [
            'title' => 'Outstanding Due Report',
            'subtitle' => 'Client-wise and booking-wise outstanding receivables.',
            'path' => '/reports/outstanding-dues',
            'file' => 'outstanding_due_report',
        ],
        'services' => [
            'title' => 'Service Collection Report',
            'subtitle' => 'Service-wise collections, refunds and open receivables.',
            'path' => '/reports/service-collections',
            'file' => 'service_collection_report',
        ],
    ];

    public function index(Request $request)
    {
        return $this->renderReport($request, 'ledger');
    }

    public function paymentMethods(Request $request)
    {
        return $this->renderReport($request, 'methods');
    }

    public function outstandingDues(Request $request)
    {
        return $this->renderReport($request, 'dues');
    }

    public function serviceCollections(Request $request)
    {
        return $this->renderReport($request, 'services');
    }

    private function renderReport(Request $request, string $reportView)
    {
        $filters = $this->filtersForReport($this->resolveFilters($request), $reportView);
        $report = $this->buildReport($filters, $reportView);

        $transactions = $reportView === 'ledger'
            ? $this->transactionQuery($filters, true)
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->paginate($filters['per_page'])
                ->withQueryString()
                ->through(fn (Payment $payment) => $this->paymentRow($payment))
            : [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'from' => null,
                'to' => null,
                'total' => 0,
            ];

        return Inertia::render('Reports/PaymentLedger/Index', [
            'report_view' => $reportView,
            'report_meta' => self::REPORTS[$reportView],
            'summary' => $report['summary'],
            'method_breakdown' => $report['method_breakdown'],
            'service_breakdown' => $report['service_breakdown'],
            'source_breakdown' => $report['source_breakdown'],
            'due_clients' => $report['due_clients'],
            'due_accounts' => $report['due_accounts'],
            'transactions' => $transactions,
            'filters' => $filters,
            'method_options' => array_values(array_unique([
                'Unspecified',
                ...self::PAYMENT_METHODS,
            ])),
            'service_options' => collect(self::MODULES)
                ->map(fn (array $module, string $key) => [
                    'value' => $key,
                    'label' => $module['label'],
                ])
                ->values()
                ->all(),
        ]);
    }

    public function export(Request $request)
    {
        $reportView = $this->resolveReportView($request->input('report_view'));
        $reportMeta = self::REPORTS[$reportView];
        $filters = $this->filtersForReport($this->resolveFilters($request), $reportView);
        $report = $this->buildReport($filters, $reportView);
        $transactions = $reportView === 'ledger'
            ? $this->transactionQuery($filters, true)
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Payment $payment) => $this->paymentRow($payment))
            : collect();
        $report['transactions'] = $transactions;

        $fileName = $reportMeta['file'] . '_' . now()->format('Y_m_d_His');

        if ($request->input('type') === 'pdf') {
            return Pdf::loadView('pdfs.payment_ledger_report', [
                'report' => $report,
                'filters' => $filters,
                'reportView' => $reportView,
                'reportMeta' => $reportMeta,
            ])->setPaper('a4', 'landscape')->download($fileName . '.pdf');
        }

        return response()->streamDownload(function () use ($transactions, $report, $filters, $reportView, $reportMeta) {
            $handle = fopen('php://output', 'w');
            $write = static fn (array $row) => fputcsv($handle, $row, escape: '\\');

            $write([$reportMeta['title']]);
            $periodLabel = $reportView === 'dues'
                ? 'As of ' . $report['summary']['as_of']
                : ($filters['period'] === 'all'
                    ? 'All time'
                    : $this->periodLabel($report['summary']['as_of'], $report['summary']['from']));
            $write(['Period', $periodLabel]);
            $write([]);
            $write(['Summary']);
            if ($reportView === 'dues') {
                $write(['Outstanding Due', number_format($report['summary']['outstanding_due'], 2, '.', '')]);
                $write(['Due Clients', $report['summary']['due_clients']]);
                $write(['Open Accounts', $report['summary']['due_accounts']]);
            } else {
                $write(['Total Received', number_format($report['summary']['total_received'], 2, '.', '')]);
                $write(['Total Refunds', number_format($report['summary']['total_refunded'], 2, '.', '')]);
                $write(['Net Collection', number_format($report['summary']['net_collection'], 2, '.', '')]);
                $write(['Entries', $report['summary']['transaction_count']]);
                if ($reportView === 'services') {
                    $write(['Outstanding Due', number_format($report['summary']['outstanding_due'], 2, '.', '')]);
                }
            }
            $write([]);

            if ($reportView === 'methods') {
                $write(['Collections by Payment Method']);
                $write(['Method', 'Entries', 'Received', 'Refunds', 'Net']);
                foreach ($report['method_breakdown'] as $row) {
                    $write([
                        $row['method'],
                        $row['transaction_count'],
                        number_format($row['received'], 2, '.', ''),
                        number_format($row['refunded'], 2, '.', ''),
                        number_format($row['net'], 2, '.', ''),
                    ]);
                }

                $write([]);
                $write(['Collection Sources']);
                $write(['Source', 'Entries', 'Received', 'Refunds', 'Net']);
                foreach ($report['source_breakdown'] as $row) {
                    $write([
                        $row['label'],
                        $row['transaction_count'],
                        number_format($row['received'], 2, '.', ''),
                        number_format($row['refunded'], 2, '.', ''),
                        number_format($row['net'], 2, '.', ''),
                    ]);
                }
            } elseif ($reportView === 'services') {
                $write(['Service-wise Financial Summary']);
                $write(['Service', 'Entries', 'Received', 'Refunds', 'Net', 'Outstanding Due', 'Open Accounts']);
                foreach ($report['service_breakdown'] as $row) {
                    $write([
                        $row['label'],
                        $row['transaction_count'],
                        number_format($row['received'], 2, '.', ''),
                        number_format($row['refunded'], 2, '.', ''),
                        number_format($row['net'], 2, '.', ''),
                        number_format($row['outstanding_due'], 2, '.', ''),
                        $row['due_accounts'],
                    ]);
                }
            } elseif ($reportView === 'dues') {
                $write(['Due by Client']);
                $write(['Client', 'Mobile', 'Accounts', 'Billed', 'Paid', 'Due']);
                foreach ($report['due_clients'] as $row) {
                    $write([
                        $row['client_name'],
                        $row['client_mobile'],
                        $row['account_count'],
                        number_format($row['billed'], 2, '.', ''),
                        number_format($row['paid'], 2, '.', ''),
                        number_format($row['due'], 2, '.', ''),
                    ]);
                }

                $write([]);
                $write(['Outstanding Accounts']);
                $write(['Client', 'Service', 'Reference', 'Description', 'Total', 'Paid', 'Due']);
                foreach ($report['due_accounts'] as $row) {
                    $write([
                        $row['client_name'],
                        $row['module_label'],
                        $row['reference'],
                        $row['description'],
                        number_format($row['total_amount'], 2, '.', ''),
                        number_format($row['paid_amount'], 2, '.', ''),
                        number_format($row['due_amount'], 2, '.', ''),
                    ]);
                }
            } else {
                $write([
                    'Date', 'Entry Type', 'Service', 'Client', 'Reference', 'Description',
                    'Source', 'Payment Method', 'Amount', 'Signed Amount', 'Recorded By', 'Notes',
                ]);

                foreach ($transactions as $transaction) {
                    $write([
                        $transaction['payment_date'],
                        $transaction['type_label'],
                        $transaction['module_label'],
                        $transaction['client_name'],
                        $transaction['reference'],
                        $transaction['description'],
                        $transaction['source_label'],
                        $transaction['payment_method'],
                        number_format($transaction['amount'], 2, '.', ''),
                        number_format($transaction['signed_amount'], 2, '.', ''),
                        $transaction['created_by'],
                        $transaction['notes'],
                    ]);
                }
            }

            fclose($handle);
        }, $fileName . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildReport(array $filters, string $reportView): array
    {
        $summaryRows = $reportView === 'dues'
            ? collect()
            : $this->transactionQuery($filters)
                ->get(['payable_type', 'type', 'payment_method', 'source', 'amount']);
        $dueAccounts = in_array($reportView, ['dues', 'services'], true)
            ? $this->dueAccounts($filters)
            : collect();

        $received = (float) $summaryRows->where('type', 'payment')->sum('amount');
        $refunded = (float) $summaryRows->where('type', 'refund')->sum('amount');

        $methodBreakdown = collect();
        $sourceBreakdown = collect();
        if ($reportView === 'methods') {
            $methodNames = collect(self::PAYMENT_METHODS)
                ->prepend('Unspecified')
                ->merge($summaryRows->map(fn ($row) => $this->methodLabel($row->payment_method)))
                ->unique()
                ->values();

            $methodBreakdown = $methodNames->map(function (string $method) use ($summaryRows) {
                $rows = $summaryRows->filter(fn ($row) => $this->methodLabel($row->payment_method) === $method);
                $received = (float) $rows->where('type', 'payment')->sum('amount');
                $refunded = (float) $rows->where('type', 'refund')->sum('amount');

                return [
                    'method' => $method,
                    'transaction_count' => $rows->count(),
                    'received' => round($received, 2),
                    'refunded' => round($refunded, 2),
                    'net' => round($received - $refunded, 2),
                ];
            })->values();

            $sourceBreakdown = $summaryRows
                ->groupBy(fn ($row) => $row->source ?: 'client')
                ->map(function (Collection $rows, string $source) {
                    $received = (float) $rows->where('type', 'payment')->sum('amount');
                    $refunded = (float) $rows->where('type', 'refund')->sum('amount');

                    return [
                        'source' => $source,
                        'label' => ucfirst($source),
                        'transaction_count' => $rows->count(),
                        'received' => round($received, 2),
                        'refunded' => round($refunded, 2),
                        'net' => round($received - $refunded, 2),
                    ];
                })
                ->sortByDesc('net')
                ->values();
        }

        $serviceBreakdown = collect();
        if ($reportView === 'services') {
            $serviceBreakdown = collect(self::MODULES)->map(function (array $module, string $key) use ($summaryRows, $dueAccounts) {
                $rows = $summaryRows->filter(fn ($row) => $this->moduleKeyForType($row->payable_type) === $key);
                $received = (float) $rows->where('type', 'payment')->sum('amount');
                $refunded = (float) $rows->where('type', 'refund')->sum('amount');
                $due = $dueAccounts->where('module', $key);

                return [
                    'module' => $key,
                    'label' => $module['label'],
                    'transaction_count' => $rows->count(),
                    'received' => round($received, 2),
                    'refunded' => round($refunded, 2),
                    'net' => round($received - $refunded, 2),
                    'outstanding_due' => round((float) $due->sum('due_amount'), 2),
                    'due_accounts' => $due->count(),
                ];
            })->values();
        }

        $dueClients = collect();
        if ($reportView === 'dues') {
            $dueClients = $dueAccounts
                ->groupBy(function (array $account) {
                    return $account['client_id']
                        ? 'client:' . $account['client_id']
                        : 'unlinked:' . mb_strtolower($account['client_name']);
                })
                ->map(function (Collection $accounts) {
                    return [
                        'client_id' => $accounts->first()['client_id'],
                        'client_name' => $accounts->first()['client_name'],
                        'client_mobile' => $accounts->first()['client_mobile'],
                        'account_count' => $accounts->count(),
                        'billed' => round((float) $accounts->sum('total_amount'), 2),
                        'paid' => round((float) $accounts->sum('paid_amount'), 2),
                        'due' => round((float) $accounts->sum('due_amount'), 2),
                        'payment_url' => $accounts->first()['client_id']
                            ? '/accounting/client-payments?client_id=' . $accounts->first()['client_id']
                            : null,
                    ];
                })
                ->sortByDesc('due')
                ->values();
        }

        return [
            'summary' => [
                'from' => $filters['from'],
                'to' => $filters['to'],
                'as_of' => $filters['to'] ?: now()->toDateString(),
                'total_received' => round($received, 2),
                'total_refunded' => round($refunded, 2),
                'net_collection' => round($received - $refunded, 2),
                'transaction_count' => $summaryRows->count(),
                'outstanding_due' => round((float) $dueAccounts->sum('due_amount'), 2),
                'due_accounts' => $dueAccounts->count(),
                'due_clients' => $dueClients->count(),
            ],
            'method_breakdown' => $methodBreakdown->all(),
            'service_breakdown' => $serviceBreakdown->all(),
            'source_breakdown' => $sourceBreakdown->all(),
            'due_clients' => $dueClients->all(),
            'due_accounts' => $reportView === 'dues' ? $dueAccounts->values()->all() : [],
        ];
    }

    /**
     * Deep link into the payments page with this account already selected, so
     * the operator can collect straight from the report.
     */
    private function paymentUrlFor(string $moduleKey, $record): ?string
    {
        if ($moduleKey === 'client-accounts') {
            return '/accounting/client-payments?client_id=' . $record->getKey();
        }

        if (! $record->client_id) {
            return null;
        }

        $modelClass = self::MODULES[$moduleKey]['class'];

        foreach (ClientAccountSummary::CATEGORIES as $categoryKey => $category) {
            if ($category['model'] === $modelClass) {
                return '/accounting/client-payments?' . http_build_query([
                    'client_id'  => $record->client_id,
                    'target_key' => $categoryKey,
                    'target_id'  => $record->getKey(),
                ]);
            }
        }

        return '/accounting/client-payments?client_id=' . $record->client_id;
    }

    private function transactionQuery(array $filters, bool $withRelations = false): Builder
    {
        $query = Payment::query()
            ->whereIn('payable_type', $this->payableTypes($filters['service']))
            ->when($filters['type'] !== 'all', fn (Builder $q) => $q->where('type', $filters['type']))
            ->when($filters['source'] !== 'all', fn (Builder $q) => $q->where('source', $filters['source']))
            ->when($filters['from'], fn (Builder $q, string $from) => $q->whereDate('payment_date', '>=', $from))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->whereDate('payment_date', '<=', $to));

        if ($filters['method'] === 'Unspecified') {
            $query->where(function (Builder $q) {
                $q->whereNull('payment_method')->orWhere('payment_method', '');
            });
        } elseif ($filters['method'] !== 'all') {
            $query->whereRaw('LOWER(TRIM(payment_method)) = ?', [mb_strtolower($filters['method'])]);
        }

        if ($filters['search']) {
            $this->applyPaymentSearch($query, $filters['search']);
        }

        if ($withRelations) {
            $query->with([
                'agent:id,name',
                'creator:id,name',
                'payable' => function (MorphTo $morphTo) {
                    $morphTo->morphWith([
                        AirlineTicket::class => ['client'],
                        Client::class => [],
                        VisaApplication::class => ['client'],
                        HotelBooking::class => ['client'],
                        TransportBooking::class => ['client'],
                        TourPackage::class => ['client'],
                        OtherService::class => ['client'],
                    ]);
                },
            ]);
        }

        return $query;
    }

    private function applyPaymentSearch(Builder $query, string $search): void
    {
        $like = '%' . $search . '%';

        $query->where(function (Builder $q) use ($like) {
            $q->where('notes', 'like', $like)
                ->orWhere('payment_method', 'like', $like)
                ->orWhereHas('agent', fn (Builder $agent) => $agent->where('name', 'like', $like))
                ->orWhere(function (Builder $payable) use ($like) {
                    foreach (self::MODULES as $module) {
                        $payable->orWhereHasMorph(
                            'payable',
                            [$module['class']],
                            function (Builder $record) use ($module, $like) {
                                $record->where(function (Builder $columns) use ($module, $like) {
                                    foreach ($module['search_columns'] as $column) {
                                        $columns->orWhere($column, 'like', $like);
                                    }
                                });

                                if ($module['has_client_relation']) {
                                    $record->orWhereHas('client', function (Builder $client) use ($like) {
                                        $client->where('name', 'like', $like)
                                            ->orWhere('mobile', 'like', $like)
                                            ->orWhere('email', 'like', $like);
                                    });
                                }
                            },
                        );
                    }
                });
        });
    }

    private function dueAccounts(array $filters): Collection
    {
        $accounts = collect();
        $modules = $filters['service'] === 'all'
            ? self::MODULES
            : [$filters['service'] => self::MODULES[$filters['service']]];
        $asOf = $filters['to'] ? Carbon::parse($filters['to']) : null;

        foreach ($modules as $key => $module) {
            $modelClass = $module['class'];
            $recordQuery = $modelClass::query();

            if ($module['has_client_relation']) {
                $recordQuery->with('client:id,name,mobile');
            }

            $records = $recordQuery
                ->withSum(['payments as received_amount' => function (Builder $query) use ($asOf) {
                    $query->where('type', 'payment');
                    $this->applyAsOfDate($query, $asOf);
                }], 'amount')
                ->withSum(['payments as refunded_amount' => function (Builder $query) use ($asOf) {
                    $query->where('type', 'refund');
                    $this->applyAsOfDate($query, $asOf);
                }], 'amount')
                ->get();

            // An invoice supersedes a booking's own price, so the report must
            // quote the same figure the payment screen will collect.
            $invoiced = $key === 'client-accounts'
                ? collect()
                : InvoiceItem::query()
                    ->where('source_type', (new $module['class'])->getMorphClass())
                    ->whereIn('source_id', $records->modelKeys())
                    ->groupBy('source_id')
                    ->selectRaw('source_id, SUM(line_total) as billed')
                    ->pluck('billed', 'source_id');

            // Whatever was credited back is no longer owed.
            $creditedBack = $key === 'client-accounts'
                ? collect()
                : CreditNoteItem::query()
                    ->where('source_type', (new $module['class'])->getMorphClass())
                    ->whereIn('source_id', $records->modelKeys())
                    ->groupBy('source_id')
                    ->selectRaw('source_id, SUM(credit_amount) as credited')
                    ->pluck('credited', 'source_id');

            foreach ($records as $record) {
                $received = (float) ($record->received_amount ?? 0);
                $refunded = (float) ($record->refunded_amount ?? 0);
                $paid = max(0, $received - $refunded);
                $total = $key === 'client-accounts'
                    ? max(0, (float) ($record->total_fee ?? 0))
                    : max(0, (float) ($invoiced[$record->getKey()] ?? $record->total_amount ?? 0)
                        - (float) ($creditedBack[$record->getKey()] ?? 0));
                $due = round(max(0, $total - $paid), 2);

                if ($due <= 0) {
                    continue;
                }

                $identity = $this->recordIdentity($record, $key);
                $row = [
                    'record_id' => $record->getKey(),
                    'module' => $key,
                    'module_label' => $module['label'],
                    'client_id' => $key === 'client-accounts' ? $record->getKey() : ($record->client_id ?? null),
                    'client_name' => $identity['client_name'],
                    'client_mobile' => $identity['client_mobile'],
                    'reference' => $identity['reference'],
                    'description' => $identity['description'],
                    'total_amount' => round($total, 2),
                    'received_amount' => round($received, 2),
                    'refunded_amount' => round($refunded, 2),
                    'paid_amount' => round($paid, 2),
                    'due_amount' => $due,
                    'status' => $record->payment_status ?: ($record->status ?? 'Open'),
                    'payment_url' => $this->paymentUrlFor($key, $record),
                ];

                if ($filters['search'] && ! $this->matchesDueSearch($row, $filters['search'])) {
                    continue;
                }

                $accounts->push($row);
            }
        }

        return $accounts->sortByDesc('due_amount')->values();
    }

    private function applyAsOfDate(Builder $query, ?Carbon $asOf): void
    {
        if (! $asOf) {
            return;
        }

        $query->where(function (Builder $dateQuery) use ($asOf) {
            $dateQuery->whereDate('payment_date', '<=', $asOf->toDateString())
                ->orWhereNull('payment_date');
        });
    }

    private function matchesDueSearch(array $row, string $search): bool
    {
        $haystack = mb_strtolower(implode(' ', [
            $row['module_label'],
            $row['client_name'],
            $row['client_mobile'],
            $row['reference'],
            $row['description'],
            $row['status'],
        ]));

        return str_contains($haystack, mb_strtolower($search));
    }

    private function paymentRow(Payment $payment): array
    {
        $module = $this->moduleKeyForType($payment->payable_type);
        $identity = $payment->payable && $module
            ? $this->recordIdentity($payment->payable, $module)
            : [
                'client_id' => null,
                'client_name' => 'Unlinked',
                'client_mobile' => '',
                'reference' => 'Payment #' . $payment->id,
                'description' => '',
            ];

        $amount = (float) $payment->amount;
        $isRefund = $payment->type === 'refund';

        return [
            'id' => $payment->id,
            'payment_date' => $payment->payment_date?->format('Y-m-d'),
            'type' => $payment->type,
            'type_label' => $isRefund ? 'Refund' : 'Payment',
            'source' => $payment->source ?: 'client',
            'source_label' => ucfirst($payment->source ?: 'client'),
            'module' => $module ?: 'unmapped',
            'module_label' => $module ? self::MODULES[$module]['label'] : 'Unmapped',
            'client_name' => $identity['client_name'],
            'client_mobile' => $identity['client_mobile'],
            'reference' => $identity['reference'],
            'description' => $identity['description'],
            'payment_method' => $this->methodLabel($payment->payment_method),
            'amount' => round($amount, 2),
            'signed_amount' => round($isRefund ? -$amount : $amount, 2),
            'agent_name' => $payment->agent?->name,
            'created_by' => $payment->creator?->name ?: 'System',
            'notes' => $payment->notes ?: '',
        ];
    }

    private function recordIdentity(Model $record, string $module): array
    {
        $client = $record->relationLoaded('client') ? $record->client : null;
        $clientName = $client?->name;
        $clientMobile = $client?->mobile;

        $name = $clientName;
        $mobile = $clientMobile;
        $reference = $record->booking_ref ?? null;
        $description = '';

        switch ($module) {
            case 'client-accounts':
                $name = $record->name ?: 'Client Account';
                $mobile = $record->mobile ?: '';
                $reference = 'CLIENT-' . $record->getKey();
                $description = $record->organization_name ?: 'General client account';
                break;
            case 'air-ticketing':
                $name = $name ?: ($record->passenger_name ?: 'Unlinked passenger');
                $mobile = $mobile ?: ($record->passenger_phone ?: '');
                $reference = $record->ticket_number
                    ?: ($record->pnr ?: ($record->reservation_pnr ?: 'AT-' . $record->getKey()));
                $description = trim(implode(' → ', array_filter([
                    $record->origin,
                    $record->destination,
                ]))) ?: ($record->airline_name ?: 'Air ticket');
                break;
            case 'visas':
                $name = $name ?: ($record->applicant_name ?: 'Unlinked applicant');
                $mobile = $mobile ?: ($record->applicant_phone ?: '');
                $description = trim(implode(' · ', array_filter([
                    $record->visa_type,
                    $record->destination_country,
                ]))) ?: 'Visa application';
                break;
            case 'hotel-bookings':
                $name = $name ?: ($record->guest_name ?: 'Unlinked guest');
                $mobile = $mobile ?: ($record->guest_phone ?: '');
                $description = trim(implode(' · ', array_filter([
                    $record->hotel_name,
                    $record->city,
                ]))) ?: 'Hotel booking';
                break;
            case 'transport-bookings':
                $name = $name ?: ($record->passenger_name ?: 'Unlinked passenger');
                $mobile = $mobile ?: ($record->passenger_phone ?: '');
                $description = trim(implode(' → ', array_filter([
                    $record->pickup_location,
                    $record->dropoff_location,
                ]))) ?: 'Transport booking';
                break;
            case 'tour-packages':
                $name = $name ?: ($record->lead_traveller_name ?: 'Unlinked traveller');
                $mobile = $mobile ?: ($record->lead_traveller_phone ?: '');
                $description = trim(implode(' · ', array_filter([
                    $record->package_name,
                    $record->destination_country,
                ]))) ?: 'Tour package';
                break;
            case 'other-services':
                $name = $name ?: ($record->customer_name ?: 'Unlinked customer');
                $mobile = $mobile ?: ($record->customer_phone ?: '');
                $description = $record->service_name ?: ($record->service_category ?: 'Other service');
                break;
        }

        return [
            'client_id' => $module === 'client-accounts' ? $record->getKey() : ($record->client_id ?? null),
            'client_name' => $name ?: 'Unlinked customer',
            'client_mobile' => $mobile ?: '',
            'reference' => $reference ?: strtoupper(substr($module, 0, 3)) . '-' . $record->getKey(),
            'description' => $description,
        ];
    }

    private function resolveFilters(Request $request): array
    {
        $service = (string) $request->input('service', 'all');
        $service = $service === 'all' || isset(self::MODULES[$service]) ? $service : 'all';

        $type = (string) $request->input('type', 'all');
        $type = in_array($type, ['all', 'payment', 'refund'], true) ? $type : 'all';

        $source = (string) $request->input('source', 'all');
        $source = in_array($source, ['all', 'client', 'agent'], true) ? $source : 'all';

        $method = (string) $request->input('method', 'all');
        $method = trim($method);
        $method = $method === '' || mb_strlen($method) > 50 ? 'all' : $method;
        $method = $method === 'all' ? 'all' : $this->canonicalMethod($method);

        $allTime = $request->boolean('all_time') || $request->input('period') === 'all';
        $hasDateInput = $request->has('from') || $request->has('to');
        $from = $allTime ? null : $this->normaliseDate($request->input('from'));
        $to = $allTime ? null : $this->normaliseDate($request->input('to'));

        if (! $allTime && ! $hasDateInput) {
            $from = now()->startOfMonth()->toDateString();
            $to = now()->toDateString();
        }

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $perPage = (int) $request->input('per_page', 50);
        $perPage = in_array($perPage, [25, 50, 100, 200], true) ? $perPage : 50;

        return [
            'search' => trim((string) $request->input('search', '')),
            'from' => $from,
            'to' => $to,
            'period' => $allTime ? 'all' : 'range',
            'service' => $service,
            'method' => $method,
            'source' => $source,
            'type' => $type,
            'per_page' => $perPage,
        ];
    }

    private function resolveReportView(mixed $value): string
    {
        return is_string($value) && isset(self::REPORTS[$value]) ? $value : 'ledger';
    }

    private function filtersForReport(array $filters, string $reportView): array
    {
        if ($reportView !== 'dues') {
            return $filters;
        }

        $filters['from'] = null;
        $filters['to'] ??= now()->toDateString();
        $filters['period'] = 'range';
        $filters['method'] = 'all';
        $filters['source'] = 'all';
        $filters['type'] = 'all';

        return $filters;
    }

    private function normaliseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function payableTypes(string $service): array
    {
        $keys = $service === 'all' ? array_keys(self::MODULES) : [$service];
        $types = [];

        foreach ($keys as $key) {
            foreach ($this->moduleAliases()[$key] as $type) {
                $types[] = $type;
            }
        }

        return array_values(array_unique($types));
    }

    private function moduleAliases(): array
    {
        static $aliases;

        if ($aliases !== null) {
            return $aliases;
        }

        $aliases = [];
        foreach (self::MODULES as $key => $module) {
            $modelClass = $module['class'];
            $model = new $modelClass;
            $aliases[$key] = array_values(array_unique([
                $module['class'],
                $model->getMorphClass(),
            ]));
        }

        return $aliases;
    }

    private function moduleKeyForType(?string $type): ?string
    {
        if (! $type) {
            return null;
        }

        foreach ($this->moduleAliases() as $key => $aliases) {
            if (in_array($type, $aliases, true)) {
                return $key;
            }
        }

        return null;
    }

    private function methodLabel(?string $method): string
    {
        $method = trim((string) $method);

        return $method !== '' ? $this->canonicalMethod($method) : 'Unspecified';
    }

    private function canonicalMethod(string $method): string
    {
        return match (mb_strtolower(trim($method))) {
            'cash' => 'Cash',
            'card', 'credit card', 'debit card' => 'Card',
            'bank' => 'Bank',
            'bank transfer', 'bank_transfer' => 'Bank Transfer',
            'bkash', 'b-kash', 'b_kash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'upay' => 'Upay',
            'cheque', 'check' => 'Cheque',
            'adjustment' => 'Adjustment',
            'other' => 'Other',
            default => trim($method),
        };
    }

    private function periodLabel(?string $asOf, ?string $from): string
    {
        if ($from && $asOf) {
            return $from . ' to ' . $asOf;
        }

        if ($from) {
            return 'From ' . $from;
        }

        if ($asOf) {
            return 'Until ' . $asOf;
        }

        return 'All time';
    }
}
