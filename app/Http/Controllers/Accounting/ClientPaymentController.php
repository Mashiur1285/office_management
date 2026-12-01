<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\VisaApplication;
use App\Services\ClientAccountSummary;
use App\Services\InvoicePaymentSync;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClientPaymentController extends Controller
{
    public function __construct(private readonly ClientAccountSummary $summary)
    {
    }

    public function index(Request $request): Response
    {
        $clients = $this->summary->payerQuery()
            ->select('id', 'name', 'passport_number', 'mobile', 'email')
            ->orderBy('name')
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'passport_number' => $client->passport_number,
                'mobile' => $client->mobile,
                'email' => $client->email,
            ]);

        $selectedClient = null;
        $selectedClientId = $request->integer('client_id');

        if ($selectedClientId) {
            $client = $this->loadClient($selectedClientId);

            if ($client) {
                $selectedClient = $this->buildSelectedClientPayload($client);
            }
        }

        return Inertia::render('Accounting/ClientPayments/Index', [
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'selectedClientId' => $selectedClientId,
            // Set when the operator arrived from the outstanding-dues report,
            // so the account they clicked is already selected.
            'preselectedTarget' => $request->filled('target_key') && $request->filled('target_id')
                ? [
                    'key' => (string) $request->input('target_key'),
                    'id'  => $request->integer('target_id'),
                ]
                : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'target_type' => ['nullable', 'in:client,service,air_ticket'],
            'target_key' => ['nullable', 'string', 'max:50'],
            'target_id' => ['nullable', 'integer'],
            'service_fee' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetType = $data['target_type'] ?? 'client';
        $targetKey = $data['target_key'] ?? 'client_account';
        $targetId = (int) ($data['target_id'] ?? $data['client_id']);
        $amount = (float) $data['amount'];

        [$client, $target] = DB::transaction(function () use ($data, $targetType, $targetKey, $targetId, $amount) {
            $client = Client::query()->lockForUpdate()->findOrFail((int) $data['client_id']);

            if ($targetType === 'client' && array_key_exists('service_fee', $data) && $data['service_fee'] !== null) {
                $client->update(['total_fee' => (float) $data['service_fee']]);
            }

            $target = $this->resolveTarget($client, $targetType, $targetKey, $targetId, true);
            $this->ensureCollectableAmount($this->financialSnapshot($target)['due_amount'], $amount);

            $target->payments()->create([
                'type' => 'payment',
                'source' => 'client',
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->syncPaymentTarget($target, $targetType);
            app(InvoicePaymentSync::class)->syncForBooking($target);

            return [$client, $target];
        });

        return redirect()
            ->route('accounting.client-payments', ['client_id' => $client->id])
            ->with('success', $this->collectionMessage($target, $client->name, $amount));
    }

    public function refund(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'target_type' => ['nullable', 'in:client,service,air_ticket'],
            'target_key' => ['nullable', 'string', 'max:50'],
            'target_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetType = $data['target_type'] ?? 'client';
        $targetKey = $data['target_key'] ?? 'client_account';
        $targetId = (int) ($data['target_id'] ?? $data['client_id']);
        $amount = (float) $data['amount'];

        [$client, $target] = DB::transaction(function () use ($data, $targetType, $targetKey, $targetId, $amount) {
            $client = Client::query()->lockForUpdate()->findOrFail((int) $data['client_id']);
            $target = $this->resolveTarget($client, $targetType, $targetKey, $targetId, true);
            $snapshot = $this->financialSnapshot($target);

            if (round($amount, 2) > round($snapshot['paid_amount'], 2)) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund cannot exceed the collected amount of ' . number_format($snapshot['paid_amount'], 2) . '.',
                ]);
            }

            $target->payments()->create([
                'type' => 'refund',
                'source' => 'client',
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? null,
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            if ($targetType === 'service') {
                $target->forceFill([
                    'refund_amount' => (float) $target->refund_amount + $amount,
                    'refund_status' => 'refunded',
                ])->save();
            }

            $this->syncPaymentTarget($target, $targetType);
            app(InvoicePaymentSync::class)->syncForBooking($target);

            return [$client, $target];
        });

        return redirect()
            ->route('accounting.client-payments', ['client_id' => $client->id])
            ->with('success', 'Refund processed successfully.');
    }

    private function loadClient(int $clientId): ?Client
    {
        return Client::query()
            ->with($this->clientRelations())
            ->find($clientId);
    }

    /** @return array<int, string> */
    private function clientRelations(): array
    {
        return array_merge(
            ['agent:id,name', 'payments.creator'],
            $this->summary->relations('.payments.creator')
        );
    }

    private function resolveTarget(Client $client, string $targetType, string $targetKey, int $targetId, bool $lock = false): Model
    {
        if ($targetType === 'client') {
            abort_unless($targetId === $client->id, 404);

            return $client;
        }

        if ($targetType === 'air_ticket') {
            return AirlineTicket::query()
                ->with('payments')
                ->where('client_id', $client->id)
                ->when($lock, fn ($query) => $query->lockForUpdate())
                ->findOrFail($targetId);
        }

        $category = ClientAccountSummary::CATEGORIES[$targetKey] ?? null;
        abort_unless($category && $targetKey !== 'air_ticketing', 404);

        $modelClass = $category['model'];

        return $modelClass::query()
            ->with('payments')
            ->where('client_id', $client->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($targetId);
    }

    /** @return array{total_amount: float, paid_amount: float, due_amount: float} */
    /**
     * Tell the operator what was taken and what is left, so they do not have
     * to go hunting for the account again to check.
     */
    private function collectionMessage(Model $target, string $clientName, float $amount): string
    {
        $remaining = $this->financialSnapshot($target->refresh())['due_amount'];

        return sprintf(
            '%s received from %s. %s',
            number_format($amount, 2),
            $clientName,
            $remaining > 0
                ? number_format($remaining, 2) . ' still due on this account.'
                : 'This account is now fully paid.'
        );
    }

    private function financialSnapshot(Model $target): array
    {
        // A booking's balance follows its invoice, so a discount given there
        // is reflected wherever the money is collected.
        if (! $target instanceof Client) {
            $balance = $this->summary->balanceFor($target);

            return [
                'total_amount' => $balance['payable'],
                'paid_amount'  => $balance['paid'],
                'due_amount'   => $balance['due'],
            ];
        }

        $totalAmount = (float) ($target->total_fee ?? 0);
        $payments = $target->relationLoaded('payments') ? $target->payments : $target->payments()->get();
        $paidAmount = round(max(0, $this->netPaid($payments)), 2);

        return [
            'total_amount' => round($totalAmount, 2),
            'paid_amount' => $paidAmount,
            'due_amount' => round(max(0, $totalAmount - $paidAmount), 2),
        ];
    }

    private function ensureCollectableAmount(float $dueAmount, float $amount): void
    {
        if ($dueAmount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'This account is already fully paid.',
            ]);
        }

        if (round($amount, 2) > round($dueAmount, 2)) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount cannot be greater than the current due (' . number_format($dueAmount, 2) . ').',
            ]);
        }
    }

    private function syncPaymentTarget(Model $target, string $targetType): void
    {
        if ($targetType === 'client') {
            $target->refresh()->load('payments');
            $paidAmount = max(0, $this->netPaid($target->payments));

            $target->forceFill([
                'partial_paid_amount' => $paidAmount,
                'current_due' => max(0, (float) $target->total_fee - $paidAmount),
            ])->save();

            return;
        }

        if (method_exists($target, 'syncPaymentStatus')) {
            $target->refresh()->syncPaymentStatus();
        }
    }

    private function buildSelectedClientPayload(Client $client): array
    {
        $categories = $this->buildCategories($client);
        $accounts = [];
        $history = [];

        foreach ($categories as $category) {
            $accounts = array_merge($accounts, $category['records']);
            $history = array_merge($history, $category['payment_history']);
        }

        usort($history, function (array $left, array $right): int {
            $dateOrder = strcmp((string) $left['payment_date'], (string) $right['payment_date']);

            return $dateOrder !== 0
                ? $dateOrder
                : strcmp((string) $left['history_key'], (string) $right['history_key']);
        });

        $totals = $this->aggregateTotals($categories);

        return [
            'id' => $client->id,
            'name' => $client->name,
            'passport_number' => $client->passport_number,
            'mobile' => $client->mobile,
            'email' => $client->email,
            'agent_name' => $client->agent?->name,
            'ticket_count' => $client->airlineTickets->count(),
            'service_fee' => $totals['service_fee'],
            'ticket_total' => $totals['ticket_total'],
            'combined_total' => $totals['combined_total'],
            'combined_cost' => $totals['combined_cost'],
            'combined_margin' => $totals['combined_margin'],
            'combined_paid' => $totals['combined_paid'],
            'combined_due' => $totals['combined_due'],
            'categories' => $categories,
            'accounts' => $accounts,
            'payment_targets' => $this->paymentTargets($accounts),
            'payment_history' => $history,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function buildCategories(Client $client): array
    {
        $categories = [];

        foreach (ClientAccountSummary::CATEGORIES as $key => $config) {
            $records = $client->getRelation($config['relation']);
            $recordPayloads = [];
            $history = [];

            foreach ($records as $record) {
                $payload = $this->recordPayload($record, $key, $config);
                $recordPayloads[] = $payload;
                $history = array_merge(
                    $history,
                    $this->paymentEntries(
                        $record->payments,
                        $key,
                        $config['label'],
                        $payload['name'],
                        $payload['booking_ref']
                    )
                );
            }

            $categories[] = $this->categoryPayload($key, $config, $recordPayloads, $history);
        }

        $clientPayments = $client->payments;
        $clientPaid = round(max(0, $this->netPaid($clientPayments)), 2);
        $clientTotal = round((float) ($client->total_fee ?? 0), 2);
        $clientRecord = [
            'id' => $client->id,
            'category_key' => 'client_account',
            'category_label' => 'Client Account',
            'name' => 'Client Service Fee',
            'detail' => 'Client-level payment history',
            'booking_ref' => 'CLIENT-' . $client->id,
            'status' => 'active',
            'payment_status' => $this->paymentStatus($clientTotal, $clientPaid),
            'currency' => 'BDT',
            'total_amount' => $clientTotal,
            'cost_amount' => 0.0,
            'margin_amount' => $clientTotal,
            'paid_amount' => $clientPaid,
            'due_amount' => round(max(0, $clientTotal - $clientPaid), 2),
            'payment_count' => $clientPayments->count(),
            'payment_target_type' => 'client',
            'payment_target_key' => 'client_account',
            'payment_target_id' => $client->id,
            'show_url' => '/clients/' . $client->id,
            'payment_url' => '/accounting/client-payments?client_id=' . $client->id,
        ];

        $categories[] = $this->categoryPayload(
            'client_account',
            [
                'label' => 'Client Account',
                'slug' => 'accounting/client-payments',
                'icon' => 'wallet',
                'color' => 'emerald',
            ],
            [$clientRecord],
            $this->paymentEntries($clientPayments, 'client_account', 'Client Account', $clientRecord['name'], $clientRecord['booking_ref'])
        );

        return $categories;
    }

    /** @param array<string, mixed> $config */
    private function categoryPayload(string $key, array $config, array $records, array $history): array
    {
        return [
            'key' => $key,
            'label' => $config['label'],
            'slug' => $config['slug'] ?? null,
            'icon' => $config['icon'],
            'color' => $config['color'],
            'record_count' => count($records),
            'payment_count' => array_sum(array_column($records, 'payment_count')),
            'total_amount' => round(array_sum(array_column($records, 'total_amount')), 2),
            'cost_amount' => round(array_sum(array_column($records, 'cost_amount')), 2),
            'margin_amount' => round(array_sum(array_column($records, 'margin_amount')), 2),
            'paid_amount' => round(array_sum(array_column($records, 'paid_amount')), 2),
            'due_amount' => round(array_sum(array_column($records, 'due_amount')), 2),
            'records' => $records,
            'payment_history' => $history,
        ];
    }

    /** @param array<string, mixed> $config */
    private function recordPayload(Model $record, string $key, array $config): array
    {
        $payments = $record->payments;

        // The invoice, where one exists, decides what is owed — the same
        // figure this page's validation will enforce on save.
        $balance = $this->summary->balanceFor($record);
        $totalAmount = $balance['payable'];
        $paidAmount = $balance['paid'];
        $isAirTicket = $key === 'air_ticketing';

        // What this booking cost the agency, from whichever column the module keeps it in.
        $costField = ClientAccountSummary::CATEGORIES[$key]['cost'] ?? null;
        $cost = round((float) ($costField ? ($record->{$costField} ?? 0) : 0), 2);
        $bookingRef = $isAirTicket
            ? (string) ($record->ticket_number ?: ($record->pnr ? 'PNR ' . $record->pnr : 'Ticket #' . $record->id))
            : (string) $record->booking_ref;
        $paymentUrl = $isAirTicket
            ? '/airline-tickets/payments?ticket_id=' . $record->id
            : '/' . $config['slug'] . '/payments?record_id=' . $record->id;

        return [
            'id' => $record->id,
            'category_key' => $key,
            'category_label' => $config['label'],
            'name' => $this->recordName($record, $key),
            'detail' => $this->recordDetail($record, $key),
            'booking_ref' => $bookingRef,
            'status' => $record->status,
            'payment_status' => $isAirTicket
                ? $this->paymentStatus($totalAmount, $paidAmount)
                : $record->payment_status,
            'currency' => $record->currency ?: 'BDT',
            'total_amount' => $totalAmount,
            'cost_amount' => $cost,
            'margin_amount' => round($totalAmount - $cost, 2),
            'fare_amount' => $balance['fare'],
            'invoiced_amount' => $balance['invoiced'],
            'discount_amount' => $balance['discount'],
            'invoice_no' => $balance['invoice_no'],
            'paid_amount' => $paidAmount,
            'due_amount' => $balance['due'],
            'credit_amount' => $balance['credit'],
            'payment_count' => $payments->count(),
            'payment_target_type' => $isAirTicket ? 'air_ticket' : 'service',
            'payment_target_key' => $key,
            'payment_target_id' => $record->id,
            'show_url' => '/' . $config['slug'] . '/' . $record->id,
            'payment_url' => $paymentUrl,
        ];
    }

    private function recordName(Model $record, string $key): string
    {
        return $this->summary->recordName($record, $key);
    }

    private function recordDetail(Model $record, string $key): string
    {
        return $this->summary->recordDetail($record, $key);
    }

    /** @return array<int, array<string, mixed>> */
    private function paymentEntries(Collection $payments, string $key, string $categoryLabel, string $recordName, string $bookingRef): array
    {
        return $payments->values()->map(function (Payment $payment) use ($key, $categoryLabel, $recordName, $bookingRef): array {
            return [
                'history_key' => $key . '-' . $payment->id . '-' . $bookingRef,
                'category_key' => $key,
                'category' => $categoryLabel,
                'record' => $recordName,
                'booking_ref' => $bookingRef,
                'id' => $payment->id,
                'type' => $payment->type,
                'is_refund' => $payment->type === 'refund',
                'source' => $payment->source,
                'payment_date' => $payment->payment_date?->format('Y-m-d'),
                'amount' => (float) $payment->amount,
                'payment_method' => $payment->payment_method,
                'notes' => $payment->notes,
                'created_by' => $payment->creator?->name,
            ];
        })->all();
    }

    /** @param array<int, array<string, mixed>> $accounts */
    private function paymentTargets(array $accounts): array
    {
        return array_map(fn (array $account) => [
            'type' => $account['payment_target_type'],
            'key' => $account['payment_target_key'],
            'id' => $account['payment_target_id'],
            'discount_amount' => $account['discount_amount'] ?? 0,
            'invoice_no' => $account['invoice_no'] ?? null,
            'fare_amount' => $account['fare_amount'] ?? null,
            'label' => $account['category_label'] . ' · ' . $account['name'] . ' · ' . $account['booking_ref'],
            'due_amount' => $account['due_amount'],
            'currency' => $account['currency'],
        ], $accounts);
    }

    /** @param array<int, array<string, mixed>> $categories */
    private function aggregateTotals(array $categories): array
    {
        $total = round(array_sum(array_column($categories, 'total_amount')), 2);
        $paid = round(array_sum(array_column($categories, 'paid_amount')), 2);
        $due = round(array_sum(array_column($categories, 'due_amount')), 2);
        $clientAccount = $this->findCategory($categories, 'client_account');
        $airTicketing = $this->findCategory($categories, 'air_ticketing');

        return [
            'service_fee' => (float) ($clientAccount['total_amount'] ?? 0),
            'ticket_total' => (float) ($airTicketing['total_amount'] ?? 0),
            'combined_total' => $total,
            'combined_cost' => round(array_sum(array_column($categories, 'cost_amount')), 2),
            'combined_margin' => round(array_sum(array_column($categories, 'margin_amount')), 2),
            'combined_paid' => $paid,
            'combined_due' => $due,
            'client_paid' => (float) ($clientAccount['paid_amount'] ?? 0),
            'ticket_paid' => (float) ($airTicketing['paid_amount'] ?? 0),
        ];
    }

    /** @param array<int, array<string, mixed>> $categories */
    private function findCategory(array $categories, string $key): ?array
    {
        foreach ($categories as $category) {
            if ($category['key'] === $key) {
                return $category;
            }
        }

        return null;
    }

    private function paymentStatus(float $totalAmount, float $paidAmount): string
    {
        return $this->summary->paymentStatus($totalAmount, $paidAmount);
    }

    private function netPaid(Collection $payments): float
    {
        return $this->summary->netPaid($payments);
    }
}
