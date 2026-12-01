<template>
    <Head title="Accounting Periods" />
    <FlashToast />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Accounting Periods</h1>
            <p class="text-sm text-gray-600">
                Closing a month freezes its figures. A closed period accepts no new entries, edits or deletions.
            </p>
        </div>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Period</th>
                            <th class="px-5 py-3">Range</th>
                            <th class="px-5 py-3 text-right">Entries</th>
                            <th class="px-5 py-3 text-right">Revenue</th>
                            <th class="px-5 py-3 text-right">Gross Profit</th>
                            <th class="px-5 py-3 text-right">Net Profit</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="period in periods" :key="period.id" :class="period.is_closed ? 'bg-gray-50/60' : ''">
                            <td class="px-5 py-3.5 font-semibold text-gray-900">{{ period.name }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ period.start_date }} → {{ period.end_date }}</td>
                            <td class="px-5 py-3.5 text-right text-gray-500">{{ period.entry_count }}</td>
                            <td class="amount-text px-5 py-3.5 text-right text-gray-700">{{ money(period.total_income) }}</td>
                            <td class="amount-text px-5 py-3.5 text-right text-violet-700">{{ money(period.gross_profit) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold" :class="period.net_profit_after_tax < 0 ? 'text-red-600' : 'text-emerald-700'">
                                <span class="amount-text">{{ money(period.net_profit_after_tax) }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[11px] font-bold"
                                    :class="period.is_closed ? 'bg-gray-200 text-gray-700' : 'bg-emerald-50 text-emerald-700'"
                                >
                                    <font-awesome-icon :icon="period.is_closed ? 'lock' : 'lock-open'" class="h-3 w-3" />
                                    {{ period.is_closed ? 'Closed' : 'Open' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button
                                    v-if="!period.is_closed"
                                    type="button"
                                    class="rounded-full bg-gray-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-gray-800"
                                    @click="confirmClose(period)"
                                >
                                    Close
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100"
                                    @click="openReopen(period)"
                                >
                                    Reopen
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!periods.length">
                            <td colspan="8" class="px-5 py-14 text-center text-sm text-gray-500">
                                No accounting period yet. One opens by itself when the first sale is posted.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Reopening needs a reason: it undoes a sign-off. -->
        <div v-if="reopenModal.open" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" @click.self="reopenModal.open = false">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-gray-900">Reopen {{ reopenModal.period?.name }}?</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Figures already reported for this month may change. Say why, so the reason is on record.
                </p>

                <div class="mt-5">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Reason</label>
                    <textarea
                        v-model="reopenForm.reason"
                        rows="3"
                        placeholder="A supplier invoice arrived late…"
                        class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm"
                    ></textarea>
                    <p v-if="reopenForm.errors.reason" class="mt-1 text-xs text-red-600">{{ reopenForm.errors.reason }}</p>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50" @click="reopenModal.open = false">
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="reopenForm.processing"
                        class="rounded-full bg-amber-600 px-5 py-2 text-sm font-semibold text-white hover:bg-amber-700 disabled:opacity-50"
                        @click="submitReopen"
                    >
                        Reopen period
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

defineProps({
    periods: { type: Array, default: () => [] },
});

const reopenModal = reactive({ open: false, period: null });
const reopenForm = useForm({ reason: '' });

function confirmClose(period) {
    if (! confirm(`Close ${period.name}? Its entries can no longer be added, edited or deleted.`)) return;

    router.post(`/accounting/periods/${period.id}/close`, {}, { preserveScroll: true });
}

function openReopen(period) {
    reopenModal.period = period;
    reopenModal.open = true;
    reopenForm.reset();
    reopenForm.clearErrors();
}

function submitReopen() {
    reopenForm.post(`/accounting/periods/${reopenModal.period.id}/reopen`, {
        preserveScroll: true,
        onSuccess: () => { reopenModal.open = false; },
    });
}

const money = (value) => `${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
</script>
