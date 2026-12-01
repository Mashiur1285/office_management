<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Client;
use App\Models\CreditNoteItem;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\SupplierPayment;
use App\Services\PassengerClientSync;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Shared CRUD/report plumbing for the sellable service modules. Each concrete
 * module only declares its model, its Inertia pages, its validation rules and
 * the option lists its form needs — everything else (filtering, stats,
 * attachments, export) is handled here so all modules behave identically.
 */
abstract class ServiceModuleController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** Inertia page folder, e.g. "Visas" resolves to Pages/Visas/Index.vue */
    abstract protected function pageFolder(): string;

    /** URL + route-name base, e.g. "visas" */
    abstract protected function routeBase(): string;

    /** Human label used in flash messages, e.g. "Visa application" */
    abstract protected function label(): string;

    /** @return array<string, mixed> Module-specific validation rules */
    abstract protected function moduleRules(): array;

    /** @return class-string Excel export class */
    abstract protected function exportClass(): string;

    /** Blade view used for the list PDF */
    abstract protected function listPdfView(): string;

    /** Extra props every form/index screen needs (dropdown option lists). */
    protected function formOptions(): array
    {
        return [];
    }

    /** Filter keys accepted on the index screen beyond search/status. */
    protected function extraFilterKeys(): array
    {
        return [];
    }

    /** Apply module-specific filters to the index query. */
    protected function applyExtraFilters($query, Request $request): void
    {
        //
    }

    /* ------------------------------------------------------------------ */
    /* CRUD                                                                */
    /* ------------------------------------------------------------------ */

    public function index(Request $request): Response
    {
        $records = $this->filteredQuery($request)
            ->with(['client:id,name', 'agent:id,name', 'payments'])
            ->paginate(20)
            ->withQueryString();

        return Inertia::render($this->pageFolder() . '/Index', array_merge([
            'records' => $records,
            'stats'   => $this->stats(),
            'filters' => $request->only(array_merge(['search', 'status', 'from', 'to'], $this->extraFilterKeys())),
        ], $this->formOptions()));
    }

    public function create(): Response
    {
        return Inertia::render($this->pageFolder() . '/Form', array_merge([
            'record'    => null,
            'clients'   => $this->clientOptions(),
            'agents'    => $this->agentOptions(),
            'nextRef'   => ($this->modelClass())::nextBookingRef(),
            'routeBase' => $this->routeBase(),
        ], $this->formOptions()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $data = $this->handleAttachments($request, $data);
        $data['created_by'] = Auth::id();

        $record = DB::transaction(function () use ($data) {
            $record = ($this->modelClass())::create($data);

            app(PassengerClientSync::class)->sync($record);

            return $record;
        });

        return redirect()->route($this->routeBase() . '.show', $record)
            ->with('success', $this->label() . ' created successfully.');
    }

    public function show(string $record): Response
    {
        $record = $this->resolveRecord($record);
        $record->load(['client', 'agent', 'creator', 'payments.creator']);

        return Inertia::render($this->pageFolder() . '/Show', array_merge([
            'record'      => $this->withAttachmentMeta($record),
            'routeBase'   => $this->routeBase(),
            'payableType' => $this->modelClass(),
        ], $this->formOptions()));
    }

    public function edit(string $record): Response
    {
        $record = $this->resolveRecord($record);

        return Inertia::render($this->pageFolder() . '/Form', array_merge([
            'record'    => $this->withAttachmentMeta($record),
            'clients'   => $this->clientOptions(),
            'agents'    => $this->agentOptions(),
            'nextRef'   => $record->booking_ref,
            'routeBase' => $this->routeBase(),
        ], $this->formOptions()));
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $record = $this->resolveRecord($record);

        $data = $request->validate($this->rules($record));

        $data = $this->handleAttachments($request, $data, $record);

        DB::transaction(function () use ($record, $data) {
            $record->update($data);

            app(PassengerClientSync::class)->sync($record);
        });

        return redirect()->route($this->routeBase() . '.show', $record)
            ->with('success', $this->label() . ' updated successfully.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $record = $this->resolveRecord($record);

        $sourceType = $record->getMorphClass();
        $hasAccountingHistory = InvoiceItem::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $record->getKey())
            ->exists()
            || CreditNoteItem::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $record->getKey())
                ->exists()
            || Payment::query()
                ->where('payable_type', $sourceType)
                ->where('payable_id', $record->getKey())
                ->exists()
            || SupplierPayment::query()
                ->where('payable_type', $sourceType)
                ->where('payable_id', $record->getKey())
                ->exists();

        if ($hasAccountingHistory) {
            throw ValidationException::withMessages([
                'record' => 'This booking cannot be deleted because it already has invoice, payment, refund, or supplier-payment history. Cancel or correct the accounting document instead.',
            ]);
        }

        Storage::disk('public')->delete($record->attachmentPaths());
        $record->delete();

        return redirect()->route($this->routeBase() . '.index')
            ->with('success', $this->label() . ' deleted successfully.');
    }

    /**
     * Route parameters are resolved by hand because the base controller is
     * shared across models and PHP forbids narrowing the parameter type in
     * the concrete subclasses.
     */
    protected function resolveRecord(string $record): Model
    {
        return ($this->modelClass())::findOrFail($record);
    }

    /* ------------------------------------------------------------------ */
    /* Export                                                              */
    /* ------------------------------------------------------------------ */

    public function export(Request $request, string $type)
    {
        $records = $this->filteredQuery($request)->with(['client', 'agent', 'payments'])->get();
        $date    = now()->format('Y-m-d');
        $slug    = $this->routeBase();

        if ($type === 'excel') {
            $exportClass = $this->exportClass();

            return Excel::download(new $exportClass($records), "{$slug}-{$date}.xlsx");
        }

        $pdf = Pdf::loadView($this->listPdfView(), [
            'records' => $records,
            'filters' => $request->only(array_merge(['search', 'status', 'from', 'to'], $this->extraFilterKeys())),
            'title'   => $this->label() . ' Report',
        ])->setPaper('a4', 'landscape');

        return $type === 'print'
            ? $pdf->stream("{$slug}-{$date}.pdf")
            : $pdf->download("{$slug}-{$date}.pdf");
    }

    /* ------------------------------------------------------------------ */
    /* Internals                                                           */
    /* ------------------------------------------------------------------ */

    protected function rules(?Model $record = null): array
    {
        return array_merge($this->commonRules(), $this->moduleRules());
    }

    /**
     * Money, sourcing, referral and workflow fields shared by every module.
     */
    protected function commonRules(): array
    {
        $model = $this->modelClass();

        return [
            'client_id'      => ['nullable', 'exists:clients,id'],
            'agent_id'       => ['nullable', 'exists:agents,id'],
            'supplier_name'  => ['nullable', 'string', 'max:255'],
            'supplier_phone' => ['nullable', 'string', 'max:30'],
            'contact_type'   => ['required', 'in:self,agent,direct_agent'],

            'referrer_name'                => ['nullable', 'string', 'max:255'],
            'referrer_phone'               => ['nullable', 'string', 'max:30'],
            'referrer_commission'          => ['nullable', 'numeric', 'min:0'],
            'referrer_commission_status'   => ['nullable', 'in:pending,disbursed'],
            'referrer_disbursement_method' => ['nullable', 'string', 'max:50'],
            'referrer_paid_at'             => ['nullable', 'date'],

            'currency'          => ['required', 'string', 'max:10'],
            'exchange_rate'     => ['required', 'numeric', 'min:0.0001'],
            'purchase_price'    => ['nullable', 'numeric', 'min:0'],
            'selling_price'     => ['nullable', 'numeric', 'min:0'],
            'service_charge'    => ['nullable', 'numeric', 'min:0'],
            'additional_charge' => ['nullable', 'numeric', 'min:0'],
            'discount'          => ['nullable', 'numeric', 'min:0'],
            'refund_amount'     => ['nullable', 'numeric', 'min:0'],
            'refund_status'     => ['nullable', 'in:pending,refunded'],

            'status' => ['required', 'in:' . implode(',', array_keys($model::STATUSES))],
            'notes'  => ['nullable', 'string'],

            'attachments'            => ['nullable', 'array'],
            'attachments.*'          => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:10240'],
            'removed_attachments'    => ['nullable', 'array'],
            'removed_attachments.*'  => ['string'],
        ];
    }

    protected function filteredQuery(Request $request)
    {
        $query = ($this->modelClass())::query()->latest();

        $query->search($request->input('search'));

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $this->applyExtraFilters($query, $request);

        return $query;
    }

    /**
     * Headline numbers for the index cards. Receivable is derived from the
     * payment ledger in one aggregate query rather than per row.
     */
    protected function stats(): array
    {
        $model = $this->modelClass();

        $totalValue = (float) $model::sum('total_amount');

        $received = (float) Payment::where('payable_type', $model)->where('type', 'payment')->sum('amount');
        $refunded = (float) Payment::where('payable_type', $model)->where('type', 'refund')->sum('amount');
        $collected = $received - $refunded;

        $statusCounts = $model::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'total'          => $model::count(),
            'this_month'     => $model::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'total_value'    => round($totalValue, 2),
            'collected'      => round($collected, 2),
            'due'            => round(max(0, $totalValue - $collected), 2),
            'gross_profit'   => round((float) $model::sum('total_amount') - (float) $model::sum('purchase_price') - (float) $model::sum('referrer_commission'), 2),
            'status_counts'  => $statusCounts,
        ];
    }

    protected function clientOptions()
    {
        return Client::select('id', 'name', 'email', 'mobile', 'passport_number', 'address')
            ->orderBy('name')
            ->get();
    }

    protected function agentOptions()
    {
        return Agent::select('id', 'name', 'mobile')
            ->orderBy('name')
            ->get();
    }

    /**
     * Keep whatever the record already had, minus the files the user removed,
     * plus anything newly uploaded. Removals are sent explicitly (rather than a
     * "keep" list) so an absent field correctly means "nothing was removed" —
     * multipart form data drops empty arrays entirely.
     */
    protected function handleAttachments(Request $request, array $data, ?Model $record = null): array
    {
        $existing = $record ? $record->attachmentPaths() : [];
        $removed  = array_values(array_intersect($existing, $data['removed_attachments'] ?? []));
        $keep     = array_values(array_diff($existing, $removed));

        if ($removed !== []) {
            Storage::disk('public')->delete($removed);
        }

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $keep[] = $file->store($this->routeBase() . '/attachments', 'public');
            }
        }

        $data['attachment_paths'] = array_values($keep);

        unset($data['attachments'], $data['removed_attachments']);

        return $data;
    }

    protected function withAttachmentMeta(Model $record): Model
    {
        $attachments = collect($record->attachmentPaths())
            ->map(fn (string $path) => [
                'path' => $path,
                'name' => basename($path),
                'url'  => Storage::disk('public')->url($path),
            ])
            ->values()
            ->all();

        $record->setAttribute('attachments', $attachments);

        return $record;
    }
}
