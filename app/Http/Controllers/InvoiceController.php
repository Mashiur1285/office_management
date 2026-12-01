<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Client;
use App\Services\BookingPricing;
use App\Services\ClientAccountSummary;
use App\Services\InvoicePaymentSync;
use App\Services\SalesLedgerPoster;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    private const DEFAULT_TERMS = "1. This quotation is valid until the stated validity date unless otherwise agreed in writing.\n"
        . "2. Prices are based on information provided and may change due to airline, embassy, or third-party fee changes.\n"
        . "3. Government fees, taxes, and third-party charges are non-refundable where applicable.\n"
        . "4. Service delivery timelines depend on external authorities and are not guaranteed.\n"
        . "5. Visa approval/acceptance is subject to the relevant authority; no guarantees are provided.\n"
        . "6. Any additional document requirements communicated later must be provided promptly by the client.\n"
        . "7. Cancellation after confirmation may incur charges based on vendor policy.\n"
        . "8. Partial payment may be required before processing begins.\n"
        . "9. This quotation is confidential and intended only for the named client.\n"
        . "10. By proceeding, the client agrees to these terms and conditions.";

    public function index(Request $request)
    {
        $search = $request->input('search');

        $invoices = Invoice::with(['client:id,name', 'creator:id,name'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('client_name', 'like', "%{$search}%")
                      ->orWhere('invoice_no', 'like', "%{$search}%")
                      ->orWhere('client_mobile', 'like', "%{$search}%");
                });
            })
            ->latest('invoice_date')
            ->latest('id')
            ->get()
            ->map(fn ($invoice) => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
                'client_name' => $invoice->client_name,
                'service_category' => $invoice->service_category,
                'service_type' => $invoice->service_type,
                'total_amount' => (float) $invoice->total_amount,
                'credited_amount' => (float) $invoice->credited_amount,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'payment_status' => $invoice->payment_status,
                'created_by' => $invoice->creator?->name,
                'pdf_path' => $invoice->pdf_path,
            ]);

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function export(Request $request, ?string $type = null)
    {
        $search = $request->input('search');

        $invoices = Invoice::with(['client:id,name', 'creator:id,name'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('client_name', 'like', "%{$search}%")
                        ->orWhere('invoice_no', 'like', "%{$search}%")
                        ->orWhere('client_mobile', 'like', "%{$search}%");
                });
            })
            ->latest('invoice_date')
            ->latest('id')
            ->get();

        if ($type === 'pdf') {
            $fileName = 'invoices-report-' . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.invoice_list_report', [
                'invoices' => $invoices,
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');

        fputcsv($handle, [
            'Invoice No',
            'Date',
            'Client',
            'Service Category',
            'Service Type',
            'Total',
            'Paid',
            'Due',
            'Status',
            'Created By',
        ]);

        foreach ($invoices as $invoice) {
            fputcsv($handle, [
                $invoice->invoice_no,
                $invoice->invoice_date?->format('Y-m-d'),
                $invoice->client_name,
                $invoice->service_category,
                $invoice->service_type,
                $invoice->total_amount,
                $invoice->paid_amount,
                $invoice->due_amount,
                $invoice->payment_status,
                $invoice->creator?->name,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = 'invoices-report-' . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function create()
    {
        $clients = Client::with('agent:id,name')
            ->select('id', 'name', 'organization_name', 'email', 'mobile', 'passport_number', 'agent_id')
            ->orderBy('name')
            ->get()
            ->map(fn($client) => [
                'id' => $client->id,
                'name' => $client->name,
                'organization_name' => $client->organization_name,
                'email' => $client->email,
                'mobile' => $client->mobile,
                'passport_number' => $client->passport_number,
                'agent_name' => $client->agent?->name,
            ]);

        $subcategories = Subcategory::where('type', 'income')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'vat_rate' => (float) $item->vat_rate,
                'category' => $item->category,
            ])
            ->values()
            ->toArray();

        $agents = Agent::select('id', 'name')
            ->orderBy('name')
            ->get();

        $organizations = Client::whereNotNull('organization_name')
            ->where('organization_name', '!=', '')
            ->distinct()
            ->orderBy('organization_name')
            ->pluck('organization_name')
            ->values();

        return Inertia::render('Invoices/Create', [
            'clients' => $clients,
            'subcategories' => $subcategories,
            'agents' => $agents,
            'organizations' => $organizations,
            'defaultTerms' => self::DEFAULT_TERMS,
            'today' => now()->toDateString(),
        ]);
    }

    /**
     * Bookings this client already holds, so the invoice form can turn them
     * into line items instead of the operator retyping every one.
     */
    public function clientServices(Request $request, Client $client, ClientAccountSummary $summary)
    {
        return response()->json([
            'services' => $summary->billableRecords(
                $client,
                $request->integer('except_invoice') ?: null
            ),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:255'],
            // Which business this sale belongs to is read off the heads its
            // lines earn under, not chosen for the invoice as a whole.
            'service_category' => ['nullable', 'in:travel_tourism,manpower_exporting,student_package,other_income'],
            // The invoice no longer names one head: each line names its own,
            // and this is written from them.
            'service_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'terms_type' => ['required', 'in:default,custom'],
            'terms_text' => ['nullable', 'string'],
            'invoice_date' => ['nullable', 'date'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_address' => ['nullable', 'string'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_description' => ['required', 'string', 'max:255'],
            // The income head this line earns under; blank takes the booking's.
            'items.*.subcategory' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            // A line billing a booking may leave the price out: the booking's
            // own price is used. A line typed by hand must carry one.
            'items.*.unit_price' => ['required_without:items.*.source_id', 'nullable', 'numeric', 'min:0'],
            'items.*.discount_type' => ['required', 'in:percent,amount'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.source_type' => ['nullable', 'string', 'required_with:items.*.source_id', Rule::in(ClientAccountSummary::sourceTypes())],
            'items.*.source_id' => ['nullable', 'integer', 'min:1', 'required_with:items.*.source_type'],
        ]);

        if ($validated['terms_type'] === 'custom' && empty(trim($validated['terms_text'] ?? ''))) {
            return back()
                ->withErrors(['terms_text' => 'Please provide custom terms and conditions.'])
                ->withInput();
        }

        $this->assertBookingsBelongToClient($validated['items'], (int) $validated['client_id']);

        $client = Client::findOrFail($validated['client_id']);
        $items = collect($validated['items'])->values();
        $subtotal = 0;
        $discountAmount = 0;
        $vatAmount = 0;
        $totalAmount = 0;

        $pricing = app(BookingPricing::class);

        $items = $items->map(function ($item) use (&$subtotal, &$discountAmount, &$vatAmount, &$totalAmount, $pricing) {
            $quantity = (float) $item['quantity'];
            $unitPrice = (float) ($item['unit_price'] ?? 0);

            // The booking's price is what a line bills, unless a price was
            // deliberately sent for it — that is how part of a booking gets
            // billed on its own invoice.
            $priceWasSent = ($item['unit_price'] ?? null) !== null && $item['unit_price'] !== '';

            $booking = $priceWasSent
                ? null
                : $pricing->resolve($item['source_type'] ?? null, $item['source_id'] ?? null);

            if ($booking) {
                ['unit_price' => $unitPrice, 'vat_rate' => $bookingVatRate] = $pricing->priceFor($booking);
                $item['unit_price'] = $unitPrice;
                $item['vat_rate']   = $bookingVatRate;
            }

            // A line earns under its own head. Left blank, a booking line takes
            // the head its module sells under.
            $head = $item['subcategory'] ?? null;

            if (! $head) {
                $head = $pricing->incomeHeadFor($item['source_type'] ?? null);
            }
            $baseAmount = $quantity * $unitPrice;
            $discountValue = (float) ($item['discount_value'] ?? 0);
            $itemDiscount = $item['discount_type'] === 'percent'
                ? ($baseAmount * $discountValue) / 100
                : $discountValue;
            $itemDiscount = min($baseAmount, max(0, $itemDiscount));
            $taxableAmount = max(0, $baseAmount - $itemDiscount);
            $itemVatRate = (float) ($item['vat_rate'] ?? 0);
            $itemVatAmount = ($taxableAmount * $itemVatRate) / 100;
            $lineTotal = $taxableAmount + $itemVatAmount;

            $subtotal += $baseAmount;
            $discountAmount += $itemDiscount;
            $vatAmount += $itemVatAmount;
            $totalAmount += $lineTotal;

            return [
                'source_type' => $item['source_type'] ?? null,
                'source_id' => $item['source_id'] ?? null,
                'service_description' => $item['service_description'],
                'subcategory' => $head,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_type' => $item['discount_type'],
                'discount_value' => $discountValue,
                'discount_amount' => $itemDiscount,
                'vat_rate' => $itemVatRate,
                'vat_amount' => $itemVatAmount,
                'line_total' => $lineTotal,
            ];
        });
        // Money is collected on the booking payment pages. An invoice that
        // bills bookings only reports what came in there, so anything typed
        // into paid amount is ignored and the sync fills it in.
        $billsBookings = $items->contains(fn (array $item) => ! empty($item['source_type']) && ! empty($item['source_id']));
        $paidAmount = $billsBookings ? 0.0 : (float) ($validated['paid_amount'] ?? 0);

        if ($paidAmount > $totalAmount) {
            return back()
                ->withErrors(['paid_amount' => 'Paid amount cannot exceed total amount.'])
                ->withInput();
        }

        $dueAmount = max(0, $totalAmount - $paidAmount);
        $paymentStatus = $paidAmount <= 0 ? 'unpaid' : ($dueAmount <= 0 ? 'paid' : 'partial');

        $invoiceDate = Carbon::parse($validated['invoice_date'] ?? now()->toDateString());

        $invoice = DB::transaction(function () use ($validated, $client, $items, $subtotal, $discountAmount, $vatAmount, $totalAmount, $paidAmount, $dueAmount, $paymentStatus, $invoiceDate) {
            $year = $invoiceDate->year;
            $nextSequence = Invoice::where('invoice_year', $year)
                ->lockForUpdate()
                ->max('sequence');
            $nextSequence = $nextSequence ? $nextSequence + 1 : 1;

            $invoiceNo = sprintf('INV-%d-%04d', $year, $nextSequence);

            $invoice = Invoice::create([
                'invoice_no' => $invoiceNo,
                'invoice_year' => $year,
                'sequence' => $nextSequence,
                'invoice_date' => $invoiceDate->toDateString(),
                'client_id' => $client->id,
                'client_name' => $client->name,
                'organization_name' => ($validated['organization_name'] ?? null) ?: $client->organization_name,
                'client_mobile' => $client->mobile,
                'client_email' => ($validated['client_email'] ?? null) ?: $client->email,
                'service_category' => $this->serviceCategoryFor($items, $validated['service_category'] ?? null),
                'service_type' => $this->serviceLabelFor($items),
                'description' => $validated['description'] ?? null,
                'terms_type' => $validated['terms_type'],
                'terms_text' => $validated['terms_type'] === 'custom'
                    ? $validated['terms_text']
                    : self::DEFAULT_TERMS,
                'company_phone' => $validated['company_phone'] ?? null,
                'company_email' => $validated['company_email'] ?? null,
                'company_address' => $validated['company_address'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'vat_rate' => 0,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'payment_date' => $validated['payment_date'] ?? null,
                'payment_method' => $validated['payment_method'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $index => $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'sl' => $index + 1,
                    'source_type' => $item['source_id'] ? $item['source_type'] : null,
                    'source_id' => $item['source_id'] ? $item['source_id'] : null,
                    'service_description' => $item['service_description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_type' => $item['discount_type'],
                    'discount_value' => $item['discount_value'],
                    'discount_amount' => $item['discount_amount'],
                    'vat_rate' => $item['vat_rate'],
                    'vat_amount' => $item['vat_amount'],
                    'line_total' => $item['line_total'],
                    'subcategory' => $item['subcategory'],
                ]);
            }

            app(SalesLedgerPoster::class)->post($invoice->fresh('items'));

            // Money already collected on the bookings counts against this
            // invoice straight away, not only once someone opens it.
            app(InvoicePaymentSync::class)->sync($invoice->fresh('items'));

            return $invoice;
        });

        $invoice->load(['client', 'items', 'creator']);

        $pdfPath = $this->storePdf($invoice);

        $invoice->update([
            'pdf_path' => $pdfPath,
        ]);

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice created successfully.');
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['client', 'items']);

        $clients = Client::with('agent:id,name')
            ->select('id', 'name', 'organization_name', 'email', 'mobile', 'passport_number', 'agent_id')
            ->orderBy('name')
            ->get()
            ->map(fn($client) => [
                'id' => $client->id,
                'name' => $client->name,
                'organization_name' => $client->organization_name,
                'email' => $client->email,
                'mobile' => $client->mobile,
                'passport_number' => $client->passport_number,
                'agent_name' => $client->agent?->name,
            ]);

        $subcategories = Subcategory::where('type', 'income')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'vat_rate' => (float) $item->vat_rate,
                'category' => $item->category,
            ])
            ->values()
            ->toArray();

        return Inertia::render('Invoices/Edit', [
            'invoice' => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
                'client_id' => $invoice->client_id,
                'organization_name' => $invoice->organization_name,
                'client_mobile' => $invoice->client_mobile,
                'client_email' => $invoice->client_email,
                'service_category' => $invoice->service_category,
                'service_type' => $invoice->service_type,
                'description' => $invoice->description,
                'terms_type' => $invoice->terms_type ?? 'default',
                'terms_text' => $invoice->terms_text ?? self::DEFAULT_TERMS,
                'company_phone' => $invoice->company_phone,
                'company_email' => $invoice->company_email,
                'company_address' => $invoice->company_address,
                'discount_amount' => (float) $invoice->discount_amount,
                'vat_rate' => (float) $invoice->vat_rate,
                'paid_amount' => (float) $invoice->paid_amount,
                'payment_date' => $invoice->payment_date?->format('Y-m-d'),
                'payment_method' => $invoice->payment_method,
                'items' => $invoice->items->map(fn ($item) => [
                    'source_type' => $item->source_type,
                    'source_id' => $item->source_id,
                    'service_description' => $item->service_description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'discount_type' => $item->discount_type ?? 'percent',
                    'discount_value' => (float) ($item->discount_value ?? 0),
                    'vat_rate' => (float) ($item->vat_rate ?? 0),
                ])->toArray(),
            ],
            'clients' => $clients,
            'subcategories' => $subcategories,
            'defaultTerms' => self::DEFAULT_TERMS,
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        if ($invoice->creditNotes()->exists()) {
            throw ValidationException::withMessages([
                'invoice' => 'An invoice with credit notes cannot be edited. Issue a correcting credit note instead so the audit trail remains intact.',
            ]);
        }

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:255'],
            // Which business this sale belongs to is read off the heads its
            // lines earn under, not chosen for the invoice as a whole.
            'service_category' => ['nullable', 'in:travel_tourism,manpower_exporting,student_package,other_income'],
            // The invoice no longer names one head: each line names its own,
            // and this is written from them.
            'service_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'terms_type' => ['required', 'in:default,custom'],
            'terms_text' => ['nullable', 'string'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_address' => ['nullable', 'string'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_description' => ['required', 'string', 'max:255'],
            // The income head this line earns under; blank takes the booking's.
            'items.*.subcategory' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            // A line billing a booking may leave the price out: the booking's
            // own price is used. A line typed by hand must carry one.
            'items.*.unit_price' => ['required_without:items.*.source_id', 'nullable', 'numeric', 'min:0'],
            'items.*.discount_type' => ['required', 'in:percent,amount'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.source_type' => ['nullable', 'string', 'required_with:items.*.source_id', Rule::in(ClientAccountSummary::sourceTypes())],
            'items.*.source_id' => ['nullable', 'integer', 'min:1', 'required_with:items.*.source_type'],
        ]);

        if ($validated['terms_type'] === 'custom' && empty(trim($validated['terms_text'] ?? ''))) {
            return back()
                ->withErrors(['terms_text' => 'Please provide custom terms and conditions.'])
                ->withInput();
        }

        $this->assertBookingsBelongToClient($validated['items'], (int) $validated['client_id']);

        $client = Client::findOrFail($validated['client_id']);
        $items = collect($validated['items'])->values();
        $subtotal = 0;
        $discountAmount = 0;
        $vatAmount = 0;
        $totalAmount = 0;

        $pricing = app(BookingPricing::class);

        $items = $items->map(function ($item) use (&$subtotal, &$discountAmount, &$vatAmount, &$totalAmount, $pricing) {
            $quantity = (float) $item['quantity'];
            $unitPrice = (float) ($item['unit_price'] ?? 0);

            // The booking's price is what a line bills, unless a price was
            // deliberately sent for it — that is how part of a booking gets
            // billed on its own invoice.
            $priceWasSent = ($item['unit_price'] ?? null) !== null && $item['unit_price'] !== '';

            $booking = $priceWasSent
                ? null
                : $pricing->resolve($item['source_type'] ?? null, $item['source_id'] ?? null);

            if ($booking) {
                ['unit_price' => $unitPrice, 'vat_rate' => $bookingVatRate] = $pricing->priceFor($booking);
                $item['unit_price'] = $unitPrice;
                $item['vat_rate']   = $bookingVatRate;
            }

            // A line earns under its own head. Left blank, a booking line takes
            // the head its module sells under.
            $head = $item['subcategory'] ?? null;

            if (! $head) {
                $head = $pricing->incomeHeadFor($item['source_type'] ?? null);
            }
            $baseAmount = $quantity * $unitPrice;
            $discountValue = (float) ($item['discount_value'] ?? 0);
            $itemDiscount = $item['discount_type'] === 'percent'
                ? ($baseAmount * $discountValue) / 100
                : $discountValue;
            $itemDiscount = min($baseAmount, max(0, $itemDiscount));
            $taxableAmount = max(0, $baseAmount - $itemDiscount);
            $itemVatRate = (float) ($item['vat_rate'] ?? 0);
            $itemVatAmount = ($taxableAmount * $itemVatRate) / 100;
            $lineTotal = $taxableAmount + $itemVatAmount;

            $subtotal += $baseAmount;
            $discountAmount += $itemDiscount;
            $vatAmount += $itemVatAmount;
            $totalAmount += $lineTotal;

            return [
                'source_type' => $item['source_type'] ?? null,
                'source_id' => $item['source_id'] ?? null,
                'service_description' => $item['service_description'],
                'subcategory' => $head,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_type' => $item['discount_type'],
                'discount_value' => $discountValue,
                'discount_amount' => $itemDiscount,
                'vat_rate' => $itemVatRate,
                'vat_amount' => $itemVatAmount,
                'line_total' => $lineTotal,
            ];
        });
        // Money is collected on the booking payment pages. An invoice that
        // bills bookings only reports what came in there, so anything typed
        // into paid amount is ignored and the sync fills it in.
        $billsBookings = $items->contains(fn (array $item) => ! empty($item['source_type']) && ! empty($item['source_id']));
        $paidAmount = $billsBookings ? 0.0 : (float) ($validated['paid_amount'] ?? 0);

        if ($paidAmount > $totalAmount) {
            return back()
                ->withErrors(['paid_amount' => 'Paid amount cannot exceed total amount.'])
                ->withInput();
        }

        $dueAmount = max(0, $totalAmount - $paidAmount);
        $paymentStatus = $paidAmount <= 0 ? 'unpaid' : ($dueAmount <= 0 ? 'paid' : 'partial');

        DB::transaction(function () use ($invoice, $validated, $client, $items, $subtotal, $discountAmount, $vatAmount, $totalAmount, $paidAmount, $dueAmount, $paymentStatus) {
            $invoice->update([
                'client_id' => $client->id,
                'client_name' => $client->name,
                'organization_name' => ($validated['organization_name'] ?? null) ?: $client->organization_name,
                'client_mobile' => $client->mobile,
                'client_email' => ($validated['client_email'] ?? null) ?: $client->email,
                'service_category' => $this->serviceCategoryFor($items, $validated['service_category'] ?? null),
                'service_type' => $this->serviceLabelFor($items),
                'description' => $validated['description'] ?? null,
                'terms_type' => $validated['terms_type'],
                'terms_text' => $validated['terms_type'] === 'custom'
                    ? $validated['terms_text']
                    : self::DEFAULT_TERMS,
                'company_phone' => $validated['company_phone'] ?? $invoice->company_phone,
                'company_email' => $validated['company_email'] ?? $invoice->company_email,
                'company_address' => $validated['company_address'] ?? $invoice->company_address,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'vat_rate' => 0,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'payment_date' => $validated['payment_date'] ?? null,
                'payment_method' => $validated['payment_method'] ?? null,
            ]);

            // Delete existing items and create new ones
            $invoice->items()->delete();
            foreach ($items as $index => $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'sl' => $index + 1,
                    'source_type' => $item['source_id'] ? $item['source_type'] : null,
                    'source_id' => $item['source_id'] ? $item['source_id'] : null,
                    'service_description' => $item['service_description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_type' => $item['discount_type'],
                    'discount_value' => $item['discount_value'],
                    'discount_amount' => $item['discount_amount'],
                    'vat_rate' => $item['vat_rate'],
                    'vat_amount' => $item['vat_amount'],
                    'line_total' => $item['line_total'],
                    'subcategory' => $item['subcategory'],
                ]);
            }

            $updatedInvoice = $invoice->fresh('items');
            app(SalesLedgerPoster::class)->post($updatedInvoice);
            // The form's paid snapshot must not overwrite real booking
            // collections when an invoice is edited.
            app(InvoicePaymentSync::class)->sync($updatedInvoice);
        });

        $invoice->load(['client', 'items', 'creator']);

        // Regenerate PDF
        $pdfPath = $this->storePdf($invoice);
        $invoice->update(['pdf_path' => $pdfPath]);

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice updated successfully.');
    }


    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'creator']);
        app(InvoicePaymentSync::class)->sync($invoice);

        return Inertia::render('Invoices/Show', [
            'invoice' => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
                'client_name' => $invoice->client_name,
                'organization_name' => $invoice->organization_name,
                'client_mobile' => $invoice->client_mobile,
                'client_email' => $invoice->client_email,
                'service_category' => $invoice->service_category,
                'service_type' => $invoice->service_type,
                'description' => $invoice->description,
                'terms_type' => $invoice->terms_type ?? 'default',
                'terms_text' => $invoice->terms_text ?? self::DEFAULT_TERMS,
                'company_phone' => $invoice->company_phone,
                'company_email' => $invoice->company_email,
                'company_address' => $invoice->company_address,
                'subtotal' => (float) $invoice->subtotal,
                'discount_amount' => (float) $invoice->discount_amount,
                'vat_amount' => (float) $invoice->vat_amount,
                'total_amount' => (float) $invoice->total_amount,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'payment_status' => $invoice->payment_status,
                'payment_date' => $invoice->payment_date?->format('Y-m-d'),
                'payment_method' => $invoice->payment_method,
                'created_by' => $invoice->creator?->name,
                'pdf_path' => $invoice->pdf_path,
                'items' => $invoice->items->map(fn ($item) => [
                    'id' => $item->id,
                    'sl' => $item->sl,
                    'service_description' => $item->service_description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'discount_type' => $item->discount_type ?? 'percent',
                    'discount_value' => (float) ($item->discount_value ?? 0),
                    'discount_amount' => (float) ($item->discount_amount ?? 0),
                    'vat_rate' => (float) ($item->vat_rate ?? 0),
                    'vat_amount' => (float) ($item->vat_amount ?? 0),
                    'line_total' => (float) $item->line_total,
                ]),
            ],
        ]);
    }

    /**
     * Acknowledgement of money received against an invoice. An invoice demands
     * payment; this confirms it arrived — they are separate documents, and a
     * settled invoice is never replaced by a second one.
     */
    public function receipt(Request $request, Invoice $invoice, InvoicePaymentSync $sync)
    {
        $sync->sync($invoice);

        $invoice->load(['client', 'items']);

        $pdf = Pdf::loadView('pdfs.money_receipt', [
            'invoice'       => $invoice,
            'payments'      => $sync->paymentsForInvoice($invoice),
            'amountInWords' => $this->amountInWords((float) $invoice->paid_amount),
        ])->setPaper('A4');

        $fileName = 'money-receipt-' . $invoice->invoice_no . '.pdf';

        return $request->query('action') === 'download'
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * A line may only bill a booking that belongs to the invoice's client.
     * Without this an id typed by hand could bill one client for another's
     * trip, or point at a booking that does not exist at all.
     */
    /**
     * What this invoice sold, read off its lines: one head named plainly, or
     * the first with a count of the rest. The invoice itself no longer picks
     * a head, so this is only the label the lists and the PDF show.
     *
     * @param \Illuminate\Support\Collection<int, array<string, mixed>> $items
     */
    private function serviceLabelFor(\Illuminate\Support\Collection $items): string
    {
        $heads = $items->pluck('subcategory')->filter()->unique()->values();

        if ($heads->isEmpty()) {
            return 'Sales';
        }

        return $heads->count() === 1
            ? (string) $heads->first()
            : $heads->first() . ' + ' . ($heads->count() - 1) . ' more';
    }

    /**
     * The business this invoice belongs to: whichever of travel, manpower,
     * student or other income its lines earn the most under.
     *
     * @param \Illuminate\Support\Collection<int, array<string, mixed>> $items
     */
    private function serviceCategoryFor(\Illuminate\Support\Collection $items, ?string $given): string
    {
        $byCategory = [];

        foreach ($items as $item) {
            $head = $item['subcategory'] ?? null;

            if (! $head) {
                continue;
            }

            $category = \App\Models\Subcategory::query()
                ->where('type', 'income')
                ->where('name', $head)
                ->value('category');

            if ($category) {
                $byCategory[$category] = ($byCategory[$category] ?? 0) + (float) $item['line_total'];
            }
        }

        if ($byCategory !== []) {
            arsort($byCategory);

            return (string) array_key_first($byCategory);
        }

        return $given ?: 'travel_tourism';
    }

    private function assertBookingsBelongToClient(array $items, int $clientId): void
    {
        foreach ($items as $index => $item) {
            $type = $item['source_type'] ?? null;
            $id   = $item['source_id'] ?? null;

            if (! $type || ! $id) {
                continue;
            }

            $modelClass = Relation::getMorphedModel($type);

            $belongs = $modelClass
                && $modelClass::query()->whereKey($id)->where('client_id', $clientId)->exists();

            if (! $belongs) {
                throw ValidationException::withMessages([
                    "items.{$index}.source_id" => 'That booking does not belong to the selected client.',
                ]);
            }
        }
    }

    private function amountInWords(float $amount): string
    {
        $taka  = (int) floor($amount);
        $poisa = (int) round(($amount - $taka) * 100);

        $words = ucfirst(Number::spell($taka)) . ' taka';

        if ($poisa > 0) {
            $words .= ' and ' . Number::spell($poisa) . ' poisa';
        }

        return $words . ' only';
    }

    public function download(Invoice $invoice)
    {
        app(InvoicePaymentSync::class)->sync($invoice);

        // Rebuild on every download so current letterhead/logo settings are
        // reflected in existing invoices instead of serving a stale PDF.
        $invoice->load(['client', 'items', 'creator']);
        $pdfPath = $this->storePdf($invoice);
        $invoice->update(['pdf_path' => $pdfPath]);

        return Storage::disk('public')->download(
            $invoice->pdf_path,
            $invoice->invoice_no . '.pdf'
        );
    }

    private function storePdf(Invoice $invoice): string
    {
        $path = 'invoices/' . $invoice->invoice_date->format('Y/m') . '/' . $invoice->invoice_no . '.pdf';

        $pdf = Pdf::loadView('pdfs.invoice_report', [
            'invoice' => $invoice,
            'defaultTerms' => self::DEFAULT_TERMS,
        ])->setPaper('A4');

        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }
}
