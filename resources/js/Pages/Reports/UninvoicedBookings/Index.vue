<template>
    <Head title="Uninvoiced Bookings" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Uninvoiced Bookings</h1>
            <p class="text-sm text-gray-600">
                Sales the accounts cannot see yet. Revenue and cost reach the books when an invoice is raised.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="rounded-2xl bg-amber-50 px-5 py-4 text-amber-800">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Bookings</p>
                <p class="mt-1.5 text-2xl font-black">{{ summary.count }}</p>
            </div>
            <div class="rounded-2xl bg-blue-50 px-5 py-4 text-blue-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Value Not Booked</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.value) }}</p>
            </div>
            <div class="rounded-2xl bg-slate-100 px-5 py-4 text-slate-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Supplier Cost</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.cost) }}</p>
            </div>
            <div class="rounded-2xl bg-violet-50 px-5 py-4 text-violet-700">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Margin At Stake</p>
                <p class="amount-text mt-1.5 text-2xl font-black">{{ money(summary.margin) }}</p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">Booked from</label>
                    <input v-model="filterForm.from" type="date" class="rounded-xl border border-gray-200 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">to</label>
                    <input v-model="filterForm.to" type="date" class="rounded-xl border border-gray-200 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-500">Service</label>
                    <select v-model="filterForm.module" class="rounded-xl border border-gray-200 px-3 py-2 text-sm">
                        <option value="">All services</option>
                        <option v-for="option in moduleOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </div>
                <button type="button" class="rounded-full bg-gray-900 px-5 py-2 text-sm font-semibold text-white hover:bg-gray-800" @click="apply">
                    Apply
                </button>
                <button type="button" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50" @click="reset">
                    Reset
                </button>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Client / service</th>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Booked</th>
                            <th class="px-5 py-3 text-right">Value</th>
                            <th class="px-5 py-3 text-right">Cost</th>
                            <th class="px-5 py-3 text-right">Margin</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="row in bookings" :key="`${row.key}-${row.id}`" class="hover:bg-amber-50/40">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-900">{{ row.client_name }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-blue-700">
                                    <font-awesome-icon :icon="row.icon" class="h-3 w-3" />
                                    {{ row.module_label }} · {{ row.detail || row.name }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-600">{{ row.booking_ref || '—' }}</td>
                            <td class="px-5 py-3.5 text-gray-600">{{ row.booked_on }}</td>
                            <td class="amount-text px-5 py-3.5 text-right font-bold text-gray-900">{{ money(row.total_amount) }}</td>
                            <td class="amount-text px-5 py-3.5 text-right text-slate-600">{{ money(row.cost_amount) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold" :class="row.margin_amount < 0 ? 'text-red-600' : 'text-violet-700'">
                                <span class="amount-text">{{ money(row.margin_amount) }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Link
                                    v-if="row.invoice_url"
                                    :href="row.invoice_url"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-blue-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-700"
                                >
                                    Invoice
                                </Link>
                                <span v-else class="text-xs text-gray-300">no client</span>
                            </td>
                        </tr>
                        <tr v-if="!bookings.length">
                            <td colspan="7" class="px-5 py-14 text-center">
                                <p class="text-base font-semibold text-emerald-700">Every booking is on an invoice.</p>
                                <p class="mt-1 text-sm text-gray-500">Nothing is missing from the accounts.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    bookings: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ count: 0, value: 0, cost: 0, margin: 0 }) },
    filters: { type: Object, default: () => ({}) },
    moduleOptions: { type: Array, default: () => [] },
});

const filterForm = reactive({
    from: props.filters?.from ?? '',
    to: props.filters?.to ?? '',
    module: props.filters?.module ?? '',
});

const apply = () => router.get('/reports/uninvoiced-bookings', { ...filterForm }, { preserveState: true, replace: true });
const reset = () => {
    filterForm.from = '';
    filterForm.to = '';
    filterForm.module = '';
    apply();
};

const money = (value) => `${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
</script>
