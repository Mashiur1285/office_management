<template>
    <Head :title="`Refund ${invoice.invoice_no}`" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Refund against {{ invoice.invoice_no }}</h1>
                <p class="text-sm text-gray-600">
                    Pick the lines being given back. The invoice itself stays as issued — a credit note records what was returned.
                </p>
            </div>
            <Link
                :href="route('invoices.show', invoice.id)"
                class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition-colors hover:bg-gray-50"
            >
                Back to invoice
            </Link>
        </div>

        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Invoice Total</p>
                    <p class="amount-text mt-1 text-lg font-bold text-gray-900">{{ money(invoice.total_amount) }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Collected</p>
                    <p class="amount-text mt-1 text-lg font-bold text-emerald-700">{{ money(invoice.paid_amount) }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Already Credited</p>
                    <p class="amount-text mt-1 text-lg font-bold text-rose-700">{{ money(invoice.credited_amount) }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Client</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">{{ invoice.client_name }}</p>
                </div>
            </div>
        </section>

        <form @submit.prevent="submit" class="space-y-6">
            <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">What is being refunded?</h2>
                    <button
                        type="button"
                        class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800"
                        @click="toggleAll"
                    >
                        {{ allSelected ? 'Clear all' : 'Select all' }}
                    </button>
                </div>

                <p v-if="form.errors.lines" class="mb-3 text-sm text-red-600">{{ form.errors.lines }}</p>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-3 py-3 w-10"></th>
                                <th class="px-3 py-3">Service</th>
                                <th class="px-3 py-3 text-right">Billed</th>
                                <th class="px-3 py-3 text-right">Refundable</th>
                                <th class="px-3 py-3 text-right w-32">Refund</th>
                                <th class="px-3 py-3 text-right w-32">Charge kept</th>
                                <th class="px-3 py-3 text-right">Customer gets</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="row in rows" :key="row.id" :class="row.refundable <= 0 ? 'opacity-50' : ''">
                                <td class="px-3 py-3">
                                    <input
                                        type="checkbox"
                                        v-model="row.selected"
                                        :disabled="row.refundable <= 0"
                                        class="h-4 w-4 rounded border-gray-300 text-rose-600 focus:ring-rose-500"
                                        @change="onToggle(row)"
                                    />
                                </td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-gray-900">{{ row.service_description }}</p>
                                    <p v-if="row.credited > 0" class="mt-0.5 text-xs text-rose-600">
                                        <span class="amount-text">{{ money(row.credited) }}</span> already refunded
                                    </p>
                                </td>
                                <td class="amount-text px-3 py-3 text-right text-gray-600">{{ money(row.line_total) }}</td>
                                <td class="amount-text px-3 py-3 text-right font-semibold text-gray-800">{{ money(row.refundable) }}</td>
                                <td class="px-3 py-3 text-right">
                                    <input
                                        v-model="row.amount"
                                        type="number" min="0" step="0.01"
                                        :disabled="!row.selected"
                                        class="w-28 rounded-lg border border-gray-200 px-2 py-1.5 text-right text-sm disabled:bg-gray-50"
                                    />
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <input
                                        v-model="row.charge"
                                        type="number" min="0" step="0.01"
                                        :disabled="!row.selected"
                                        placeholder="0.00"
                                        class="w-28 rounded-lg border border-gray-200 px-2 py-1.5 text-right text-sm disabled:bg-gray-50"
                                    />
                                    <button
                                        v-if="row.selected && row.suggested_charge > 0 && Number(row.charge || 0) !== row.suggested_charge"
                                        type="button"
                                        class="mt-1 block w-28 text-right text-[11px] font-semibold text-amber-700 hover:underline"
                                        @click="applySuggestedCharge(row)"
                                    >
                                        Policy: <span class="amount-text">{{ money(row.suggested_charge) }}</span>
                                    </button>
                                </td>
                                <td class="px-3 py-3 text-right font-bold" :class="rowCredit(row) < 0 ? 'text-red-600' : 'text-gray-900'">
                                    <span class="amount-text">{{ money(rowCredit(row)) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 grid gap-3 rounded-2xl bg-gray-50 p-4 text-sm sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-gray-500">Selected</p>
                        <p class="amount-text mt-1 font-bold text-gray-900">{{ money(totals.selected) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Charges kept</p>
                        <p class="amount-text mt-1 font-bold text-amber-700">{{ money(totals.charge) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Customer gets back</p>
                        <p class="amount-text mt-1 text-lg font-black text-rose-700">{{ money(totals.credit) }}</p>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-lg font-semibold text-gray-900">Returning the money</h2>

                <div class="grid gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Refund now</label>
                        <input
                            v-model="form.refund_amount"
                            type="number" min="0" step="0.01"
                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm"
                        />
                        <p class="mt-1 text-xs text-gray-400">Leave 0 to record the credit and pay it later.</p>
                        <p v-if="form.errors.refund_amount" class="mt-1 text-xs text-red-600">{{ form.errors.refund_amount }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Method</label>
                        <select v-model="form.payment_method" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm">
                            <option v-for="method in methods" :key="method" :value="method">{{ method }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Date</label>
                        <input v-model="form.credit_date" type="date" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm" />
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Reason</label>
                        <input
                            v-model="form.reason"
                            type="text"
                            placeholder="Why is this being refunded?"
                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm"
                        />
                    </div>
                </div>

                <p class="mt-4 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    Fully refunded services are marked cancelled. The revenue and supplier cost are reversed in this month's books.
                </p>
            </section>

            <div class="flex items-center justify-end gap-3">
                <Link :href="route('invoices.show', invoice.id)" class="rounded-full border border-gray-300 px-6 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing || totals.credit <= 0"
                    class="inline-flex items-center gap-2 rounded-full bg-rose-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-rose-700 disabled:opacity-50"
                >
                    <font-awesome-icon v-if="form.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                    Refund
                </button>
            </div>
        </form>

        <section v-if="creditNotes.length" class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Credit notes already issued</h2>
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Number</th>
                        <th class="px-3 py-3">Date</th>
                        <th class="px-3 py-3">Reason</th>
                        <th class="px-3 py-3 text-right">Credited</th>
                        <th class="px-3 py-3 text-right">Refunded</th>
                        <th class="px-3 py-3 text-right">PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="note in creditNotes" :key="note.id">
                        <td class="px-3 py-3 font-semibold text-gray-900">{{ note.credit_note_no }}</td>
                        <td class="px-3 py-3 text-gray-600">{{ note.credit_date }}</td>
                        <td class="px-3 py-3 text-gray-600">{{ note.reason || '—' }}</td>
                        <td class="amount-text px-3 py-3 text-right font-semibold text-rose-700">{{ money(note.total_amount) }}</td>
                        <td class="amount-text px-3 py-3 text-right text-emerald-700">{{ money(note.refunded_amount) }}</td>
                        <td class="px-3 py-3 text-right">
                            <a :href="route('credit-notes.pdf', note.id)" target="_blank" class="text-blue-700 hover:underline">Open</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    invoice: { type: Object, required: true },
    creditNotes: { type: Array, default: () => [] },
});

const methods = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket', 'Card', 'Other'];

const rows = ref(props.invoice.items.map((item) => ({
    ...item,
    selected: false,
    amount: '',
    charge: '',
})));

const form = useForm({
    credit_date: new Date().toISOString().split('T')[0],
    reason: '',
    lines: [],
    refund_amount: '',
    payment_method: 'Cash',
    payment_date: new Date().toISOString().split('T')[0],
});

const rowCredit = (row) => {
    if (! row.selected) return 0;

    return Math.max(0, (Number(row.amount) || 0) - (Number(row.charge) || 0));
};

const selectedRows = computed(() => rows.value.filter((row) => row.selected && Number(row.amount) > 0));

const totals = computed(() => {
    const selected = selectedRows.value.reduce((sum, row) => sum + (Number(row.amount) || 0), 0);
    const charge = selectedRows.value.reduce((sum, row) => sum + (Number(row.charge) || 0), 0);

    return { selected, charge, credit: Math.max(0, selected - charge) };
});

const allSelected = computed(() => rows.value.filter((row) => row.refundable > 0).every((row) => row.selected));

/**
 * Ticking a line offers the whole refundable amount. The charge stays empty:
 * keeping the customer's money is a decision the operator makes, never a
 * default the form makes for them.
 */
function onToggle(row) {
    row.amount = row.selected ? String(row.refundable) : '';
    row.charge = '';
}

/** Apply the ticket's own cancellation policy to this line. */
function applySuggestedCharge(row) {
    row.charge = String(row.suggested_charge);
}

function toggleAll() {
    const target = ! allSelected.value;

    rows.value.forEach((row) => {
        if (row.refundable <= 0) return;
        row.selected = target;
        onToggle(row);
    });
}

// Default to handing back everything being credited.
watch(() => totals.value.credit, (credit) => {
    form.refund_amount = credit > 0 ? String(credit.toFixed(2)) : '';
});

const money = (value) => `${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

function submit() {
    form.transform((data) => ({
        ...data,
        payment_date: data.credit_date,
        lines: selectedRows.value.map((row) => ({
            invoice_item_id: row.id,
            amount: Number(row.amount) || 0,
            charge: Number(row.charge) || 0,
        })),
    })).post(route('invoices.refund.store', props.invoice.id));
}
</script>
