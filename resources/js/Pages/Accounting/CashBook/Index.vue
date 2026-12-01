<template>
    <Head title="Cash Book" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Cash Book</h1>
            <p class="text-sm text-gray-600">Money in, money out, and what is left. Profit is not the same as cash.</p>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">From</label>
                    <input v-model="filterForm.from" type="date" class="rounded-xl border border-gray-200 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">To</label>
                    <input v-model="filterForm.to" type="date" class="rounded-xl border border-gray-200 px-3 py-2 text-sm" />
                </div>
                <button type="button" class="rounded-full bg-gray-900 px-5 py-2 text-sm font-semibold text-white hover:bg-gray-800" @click="apply">Apply</button>
                <button type="button" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50" @click="reset">All time</button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            <div class="rounded-2xl bg-emerald-50 px-5 py-4 text-emerald-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Money In</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.total_in) }}</p>
                <p class="mt-1 text-xs opacity-80">Collected from clients</p>
            </div>
            <div class="rounded-2xl bg-rose-50 px-5 py-4 text-rose-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Money Out</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.total_out) }}</p>
                <p class="mt-1 text-xs opacity-80">Refunds, suppliers and expenses</p>
            </div>
            <div class="rounded-2xl px-5 py-4" :class="summary.net_position < 0 ? 'bg-red-50 text-gray-900' : 'bg-blue-50 text-gray-900'">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Net Position</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.net_position) }}</p>
                <p class="mt-1 text-xs opacity-80">{{ summary.net_position < 0 ? 'More has gone out than came in' : 'Held after everything paid' }}</p>
            </div>
        </div>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-lg font-semibold text-gray-900">Where it went</h2>
                </div>
                <table class="min-w-full text-left text-sm">
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="px-5 py-3 text-gray-600">Refunded to clients</td>
                            <td class="amount-text px-5 py-3 text-right font-semibold">{{ money(summary.refunded) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-gray-600">Paid to suppliers</td>
                            <td class="amount-text px-5 py-3 text-right font-semibold">{{ money(summary.paid_to_suppliers) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-gray-600">Operating expenses</td>
                            <td class="amount-text px-5 py-3 text-right font-semibold">{{ money(summary.operating_expenses) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-gray-600">Non-operating expenses</td>
                            <td class="amount-text px-5 py-3 text-right font-semibold">{{ money(summary.non_operating_expenses) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-lg font-semibold text-gray-900">By payment method</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Only movements that recorded a method.</p>
                </div>
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Method</th>
                            <th class="px-5 py-3 text-right">In</th>
                            <th class="px-5 py-3 text-right">Out</th>
                            <th class="px-5 py-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="row in byMethod" :key="row.method">
                            <td class="px-5 py-3 font-semibold text-gray-900">{{ row.method }}</td>
                            <td class="amount-text px-5 py-3 text-right">{{ money(row.received) }}</td>
                            <td class="amount-text px-5 py-3 text-right">{{ money(row.refunded + row.paid_to_suppliers) }}</td>
                            <td class="amount-text px-5 py-3 text-right font-bold">
                                <span class="amount-text">{{ money(row.balance) }}</span>
                            </td>
                        </tr>
                        <tr v-if="!byMethod.length">
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-gray-500">No money has moved yet.</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="summary.untracked_out > 0" class="border-t border-gray-100 px-5 py-3 text-xs text-amber-700">
                    <span class="amount-text">{{ money(summary.untracked_out) }}</span> of expenses is not shown above — expense forms do not record a payment method.
                </p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Recent movements</h2>
            </div>
            <div class="max-h-[520px] overflow-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="sticky top-0 bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Movement</th>
                            <th class="px-5 py-3">Detail</th>
                            <th class="px-5 py-3">Method</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="(row, index) in entries" :key="index">
                            <td class="px-5 py-3 text-gray-600">{{ row.date }}</td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-md px-2 py-0.5 text-[11px] font-bold"
                                    :class="row.direction === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    {{ row.label }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-gray-600">{{ row.detail || '—' }}</td>
                            <td class="px-5 py-3 text-gray-500">{{ row.method }}</td>
                            <td class="amount-text px-5 py-3 text-right font-bold">
                                {{ row.direction === 'in' ? '+' : '' }} <span class="amount-text">{{ money(row.amount) }}</span>
                            </td>
                        </tr>
                        <tr v-if="!entries.length">
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-gray-500">Nothing recorded in this range.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    summary: { type: Object, default: () => ({}) },
    byMethod: { type: Array, default: () => [] },
    entries: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filterForm = reactive({ from: props.filters?.from ?? '', to: props.filters?.to ?? '' });

const apply = () => router.get('/accounting/cash-book', { ...filterForm }, { preserveState: true, replace: true });
const reset = () => { filterForm.from = ''; filterForm.to = ''; apply(); };

const money = (value) => `${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
</script>
