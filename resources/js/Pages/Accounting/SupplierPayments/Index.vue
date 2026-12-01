<template>
    <Head title="Supplier Payments" />
    <FlashToast />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Supplier Payments</h1>
            <p class="text-sm text-gray-600">What the agency owes airlines, hotels and agents — and what has been paid.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="rounded-2xl bg-slate-100 px-5 py-4 text-slate-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Total Cost</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.total_cost) }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-50 px-5 py-4 text-emerald-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Paid To Suppliers</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.total_paid) }}</p>
            </div>
            <div class="rounded-2xl bg-rose-50 px-5 py-4 text-rose-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Still Payable</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.total_payable) }}</p>
            </div>
            <div class="rounded-2xl bg-amber-50 px-5 py-4 text-amber-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Open Bookings</p>
                <p class="mt-1.5 text-2xl font-black">{{ summary.open_count }}</p>
            </div>
        </div>

        <section v-if="suppliers.length" class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Owed by supplier</h2>
            </div>
            <table class="min-w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3 text-right">Bookings</th>
                        <th class="px-5 py-3 text-right">Cost</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-right">Payable</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="row in suppliers" :key="row.supplier_name" class="hover:bg-gray-50/60">
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ row.supplier_name }}</td>
                        <td class="px-5 py-3 text-right text-gray-500">{{ row.booking_count }}</td>
                        <td class="amount-text px-5 py-3 text-right text-gray-600">{{ money(row.cost_amount) }}</td>
                        <td class="amount-text px-5 py-3 text-right text-emerald-700">{{ money(row.paid_amount) }}</td>
                        <td class="px-5 py-3 text-right font-bold" :class="row.payable_amount > 0 ? 'text-rose-700' : 'text-gray-400'">
                            <span class="amount-text">{{ money(row.payable_amount) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">Service</label>
                    <select v-model="filterForm.module" class="rounded-xl border border-gray-200 px-3 py-2 text-sm">
                        <option value="">All services</option>
                        <option v-for="option in moduleOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 pb-2 text-sm text-gray-700">
                    <input v-model="filterForm.show_settled" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                    Show settled bookings
                </label>
                <button type="button" class="rounded-full bg-gray-900 px-5 py-2 text-sm font-semibold text-white hover:bg-gray-800" @click="apply">
                    Apply
                </button>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Booking</th>
                            <th class="px-5 py-3">Supplier</th>
                            <th class="px-5 py-3 text-right">Cost</th>
                            <th class="px-5 py-3 text-right">Paid</th>
                            <th class="px-5 py-3 text-right">Payable</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="row in bookings" :key="`${row.key}-${row.id}`" class="hover:bg-rose-50/40">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-900">{{ row.client_name || '—' }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-blue-700">
                                    <font-awesome-icon :icon="row.icon" class="h-3 w-3" />
                                    {{ row.module_label }} · {{ row.booking_ref || row.detail }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-gray-700">{{ row.supplier_name }}</td>
                            <td class="amount-text px-5 py-3.5 text-right text-gray-600">{{ money(row.cost_amount) }}</td>
                            <td class="amount-text px-5 py-3.5 text-right text-emerald-700">{{ money(row.paid_amount) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold" :class="row.payable_amount > 0 ? 'text-rose-700' : 'text-gray-400'">
                                <span class="amount-text">{{ money(row.payable_amount) }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button
                                    v-if="row.payable_amount > 0"
                                    type="button"
                                    class="rounded-full bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700"
                                    @click="openPay(row)"
                                >
                                    Pay
                                </button>
                                <span v-else class="text-xs font-semibold text-emerald-700">Settled</span>
                            </td>
                        </tr>
                        <tr v-if="!bookings.length">
                            <td colspan="6" class="px-5 py-14 text-center">
                                <p class="text-base font-semibold text-emerald-700">Nothing is owed to suppliers.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="recentPayments.length" class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Recent supplier payments</h2>
            </div>
            <table class="min-w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">By</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="payment in recentPayments" :key="payment.id">
                        <td class="px-5 py-3 text-gray-600">{{ payment.payment_date }}</td>
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ payment.supplier_name || '—' }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ payment.payment_method }}</td>
                        <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ payment.reference || '—' }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ payment.created_by || '—' }}</td>
                        <td class="amount-text px-5 py-3 text-right font-bold text-gray-900">{{ money(payment.amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Pay a supplier -->
        <div v-if="payModal.open" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" @click.self="payModal.open = false">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-gray-900">Pay supplier</h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ payModal.row?.supplier_name }} · {{ payModal.row?.module_label }}
                    · owed <strong class="amount-text text-rose-700">{{ money(payModal.row?.payable_amount) }}</strong>
                </p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Amount</label>
                        <input v-model="form.amount" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm" />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-red-600">{{ form.errors.amount }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Method</label>
                            <select v-model="form.payment_method" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm">
                                <option v-for="method in methods" :key="method" :value="method">{{ method }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Date</label>
                            <input v-model="form.payment_date" type="date" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Reference <span class="text-gray-400 font-normal">(optional)</span></label>
                        <input v-model="form.reference" type="text" placeholder="Cheque no, txn id…" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50" @click="payModal.open = false">
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="rounded-full bg-rose-600 px-5 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                        @click="submitPay"
                    >
                        Record payment
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';
import { reactive } from 'vue';

const props = defineProps({
    bookings: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    recentPayments: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    moduleOptions: { type: Array, default: () => [] },
});

const methods = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket', 'Cheque', 'Card', 'Other'];

const filterForm = reactive({
    module: props.filters?.module ?? '',
    show_settled: props.filters?.show_settled ?? false,
});

const payModal = reactive({ open: false, row: null });

const form = useForm({
    module: '',
    record_id: '',
    amount: '',
    payment_method: 'Cash',
    payment_date: new Date().toISOString().split('T')[0],
    reference: '',
    notes: '',
});

function openPay(row) {
    payModal.row = row;
    payModal.open = true;
    form.clearErrors();
    form.module = row.key;
    form.record_id = row.id;
    // Offer the whole outstanding amount; the operator can pay less.
    form.amount = String(row.payable_amount);
}

function submitPay() {
    form.post('/accounting/supplier-payments', {
        preserveScroll: true,
        onSuccess: () => { payModal.open = false; },
    });
}

const apply = () => router.get('/accounting/supplier-payments', { ...filterForm }, { preserveState: true, replace: true });

const money = (value) => `${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
</script>
