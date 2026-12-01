<template>
    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-2">
                <font-awesome-icon icon="wallet" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Payment Ledger</h2>
            </div>
            <button
                type="button"
                class="bg-[#1d4ed8] text-white px-4 py-2 rounded-full text-xs font-semibold hover:bg-[#1e40af] transition flex items-center gap-2"
                @click="showForm = ! showForm"
            >
                <font-awesome-icon :icon="showForm ? 'xmark' : 'plus'" class="w-3 h-3" />
                {{ showForm ? 'Close' : 'Record Payment' }}
            </button>
        </div>

        <!-- Money summary -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="rounded-xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                <div class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Total Billed</div>
                <div class="amount-text text-xl font-bold mt-1">{{ record.currency }} {{ money(record.total_amount) }}</div>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-3">
                <div class="text-[11px] uppercase tracking-wider text-emerald-500 font-semibold">Collected</div>
                <div class="amount-text text-xl font-bold mt-1">{{ money(record.total_paid_amount) }}</div>
            </div>
            <div class="rounded-xl border border-red-100 bg-red-50/70 px-4 py-3">
                <div class="text-[11px] uppercase tracking-wider text-red-500 font-semibold">Due</div>
                <div class="amount-text text-xl font-bold mt-1">{{ money(record.due_amount) }}</div>
            </div>
            <div class="rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3">
                <div class="text-[11px] uppercase tracking-wider text-blue-500 font-semibold">Gross Profit</div>
                <div class="amount-text text-xl font-bold mt-1">{{ money(record.gross_profit) }}</div>
            </div>
        </div>

        <!-- Add payment -->
        <form v-if="showForm" class="rounded-2xl border border-gray-200 bg-gray-50/60 p-5 mb-6" @submit.prevent="submit">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="label">Entry Type</label>
                    <select v-model="form.type" class="input">
                        <option value="payment">Payment received</option>
                        <option value="refund">Refund issued</option>
                    </select>
                </div>
                <div>
                    <label class="label">Source</label>
                    <select v-model="form.source" class="input">
                        <option value="client">From / to customer</option>
                        <option value="agent">From / to agent</option>
                    </select>
                </div>
                <div>
                    <label class="label">Amount ({{ record.currency }})</label>
                    <input v-model="form.amount" type="number" step="0.01" min="0.01" class="input" placeholder="0.00" />
                    <p v-if="form.errors.amount" class="err">{{ form.errors.amount }}</p>
                </div>
                <div>
                    <label class="label">Method</label>
                    <select v-model="form.payment_method" class="input">
                        <option v-for="method in methods" :key="method" :value="method">{{ method }}</option>
                    </select>
                    <p v-if="form.errors.payment_method" class="err">{{ form.errors.payment_method }}</p>
                </div>
                <div>
                    <label class="label">Date</label>
                    <input v-model="form.payment_date" type="date" class="input" />
                    <p v-if="form.errors.payment_date" class="err">{{ form.errors.payment_date }}</p>
                </div>
                <div>
                    <label class="label">Reference / Notes</label>
                    <input v-model="form.notes" type="text" class="input" placeholder="Transaction ID, bank, remarks" />
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 mt-4">
                <button type="button" class="px-5 py-2 rounded-full text-sm font-semibold border border-gray-200 text-gray-700 hover:bg-white transition" @click="showForm = false">Cancel</button>
                <button type="submit" :disabled="form.processing" class="bg-emerald-600 text-white px-6 py-2 rounded-full text-sm font-semibold hover:bg-emerald-700 transition disabled:opacity-60 flex items-center gap-2">
                    <font-awesome-icon v-if="form.processing" icon="spinner" class="w-3.5 h-3.5 animate-spin" />
                    Save Entry
                </button>
            </div>
        </form>

        <!-- Ledger table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/60">
                        <th class="th">Date</th>
                        <th class="th">Type</th>
                        <th class="th">Source</th>
                        <th class="th">Method</th>
                        <th class="th text-right">Amount</th>
                        <th class="th">Notes</th>
                        <th class="th">Recorded By</th>
                        <th class="th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-if="! payments.length">
                        <td colspan="8" class="px-4 py-10 text-center text-gray-400">No payment entries yet.</td>
                    </tr>
                    <tr v-for="payment in payments" :key="payment.id" class="hover:bg-gray-50/50">
                        <td class="td">{{ formatDate(payment.payment_date) }}</td>
                        <td class="td">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold capitalize"
                                  :class="payment.type === 'refund' ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'">
                                {{ payment.type }}
                            </span>
                        </td>
                        <td class="td capitalize">{{ payment.source }}</td>
                        <td class="td">{{ payment.payment_method }}</td>
                        <td class="amount-text td text-right font-semibold">
                            {{ payment.type === 'refund' ? '' : '+' }}<span class="amount-text">{{ money(payment.amount) }}</span>
                        </td>
                        <td class="td text-gray-500">{{ payment.notes || '—' }}</td>
                        <td class="td text-gray-500">{{ payment.creator?.name ?? '—' }}</td>
                        <td class="td text-right">
                            <button type="button" title="Remove entry" class="text-gray-300 hover:text-red-500 transition" @click="remove(payment)">
                                <font-awesome-icon icon="trash" class="w-3.5 h-3.5" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    record:    { type: Object, required: true },
    routeBase: { type: String, required: true },
});

const methods = ['Cash', 'Bank Transfer', 'bKash', 'Nagad', 'Rocket', 'Card', 'Cheque', 'Adjustment'];

const showForm = ref(false);

const payments = computed(() => props.record.payments ?? []);

const form = useForm({
    type:           'payment',
    source:         'client',
    amount:         '',
    payment_method: 'Cash',
    payment_date:   new Date().toISOString().slice(0, 10),
    notes:          '',
});

function submit() {
    form.post(`/${props.routeBase}/${props.record.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('amount', 'notes');
            showForm.value = false;
        },
    });
}

function remove(payment) {
    if (! window.confirm('Remove this payment entry?')) return;

    router.delete(`/${props.routeBase}/${props.record.id}/payments/${payment.id}`, { preserveScroll: true });
}

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white; }
.err   { @apply text-xs text-red-500 mt-1; }
.th    { @apply text-left px-4 py-3 font-semibold text-gray-500 text-xs uppercase tracking-wider whitespace-nowrap; }
.td    { @apply px-4 py-3 whitespace-nowrap; }
</style>
