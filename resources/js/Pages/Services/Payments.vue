<template>
    <Head :title="`${module.label} Payments`" />

    <div class="min-h-screen bg-[#f5f6f8] px-4 py-8 md:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-[32px] font-bold tracking-tight text-gray-900">{{ module.label }} Payments</h1>
                    <p class="text-sm text-gray-500">Search a booking, collect payment, and track its remaining due.</p>
                </div>
                <Link
                    :href="`/${module.slug}/create`"
                    class="inline-flex w-fit items-center gap-2 rounded-full bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af]"
                >
                    <font-awesome-icon icon="plus" class="h-3.5 w-3.5" />
                    Add {{ module.label }}
                </Link>
            </div>

            <FlashToast />

            <div
                v-if="flash.success"
                class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm"
            >
                <font-awesome-icon icon="circle-check" class="h-5 w-5" />
                <span>{{ flash.success }}</span>
            </div>

            <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Select {{ module.label }}</h2>
                        <p class="text-sm text-gray-500">Search by name, booking reference, client, or service detail.</p>
                    </div>

                    <div ref="recordDropdownRef" class="relative w-full lg:max-w-xl">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                            <font-awesome-icon icon="magnifying-glass" class="h-4 w-4 text-gray-400" />
                        </div>
                        <input
                            v-model="search"
                            @focus="showRecordDropdown = true"
                            type="text"
                            placeholder="Search booking..."
                            class="w-full rounded-xl border border-gray-300 py-2.5 pl-11 pr-4 text-sm transition-shadow focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1d4ed8]"
                        />
                        <div
                            v-if="showRecordDropdown"
                            class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"
                        >
                            <button
                                v-for="record in filteredRecords"
                                :key="record.id"
                                type="button"
                                @click="selectRecord(record.id)"
                                class="block w-full border-b border-gray-50 px-4 py-2.5 text-left last:border-0 hover:bg-gray-50"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="truncate text-sm font-bold text-gray-900">{{ record.display_name }}</div>
                                    <span
                                        class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="listPaymentStatus(record).class"
                                    >
                                        {{ listPaymentStatus(record).label }}<span v-if="Number(record.due_amount) > 0" class="amount-text"> · {{ money(record.due_amount, record.currency) }}</span>
                                    </span>
                                </div>
                                <div class="mt-0.5 flex items-center justify-between gap-3 text-[11px] text-gray-500">
                                    <div class="truncate">
                                        {{ record.detail || 'No service detail' }}
                                        <span v-if="record.client_name"> · {{ record.client_name }}</span>
                                    </div>
                                    <span class="shrink-0 font-semibold">{{ record.booking_ref || 'No ref' }}</span>
                                </div>
                            </button>
                            <div v-if="filteredRecords.length === 0" class="px-4 py-3 text-center text-sm italic text-gray-500">
                                No booking found
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="selectedRecord" class="mt-5 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="text-base font-bold text-gray-900">{{ selectedRecord.display_name }}</div>
                            <div class="mt-1 text-sm text-gray-600">{{ selectedRecord.detail || 'Service booking' }}</div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-blue-700 shadow-sm">
                                {{ selectedRecord.booking_ref || 'Selected' }}
                            </span>
                            <span class="rounded-full px-3 py-1 text-xs font-bold shadow-sm" :class="recordPaymentStatus.class">
                                {{ recordPaymentStatus.label }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Client</p>
                            <p class="mt-1 truncate font-semibold text-gray-800">{{ selectedRecord.client_name || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Booking Ref</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedRecord.booking_ref || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Status</p>
                            <p class="mt-1 font-semibold capitalize text-gray-800">{{ selectedRecord.status || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Currency</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedRecord.currency || 'BDT' }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-5 rounded-2xl border border-dashed border-gray-200 px-4 py-8 text-center text-sm text-gray-400">
                    Search and select a booking from the field above.
                </div>
            </section>

            <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
                <section class="space-y-6">
                    <div v-if="selectedRecord" class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-5">
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">{{ selectedRecord.display_name }}</h2>
                                <p class="text-sm text-gray-500">{{ selectedRecord.detail || 'Service booking' }}</p>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-bold" :class="recordPaymentStatus.class">
                                    {{ recordPaymentStatus.label }}
                                </span>
                                <Link
                                    :href="`/${module.slug}/${selectedRecord.id}`"
                                    class="rounded-full bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600 transition hover:bg-gray-200"
                                >
                                    View Details
                                </Link>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-2xl bg-blue-50 px-4 py-3 text-blue-700">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">Total Billed</p>
                                <p class="mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">
                                    <span class="amount-text">{{ money(selectedRecord.total_amount, selectedRecord.currency) }}</span>
                                </p>
                            </div>
                            <div class="rounded-2xl bg-emerald-50 px-4 py-3 text-emerald-700">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">Collected</p>
                                <p class="mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">
                                    <span class="amount-text">{{ money(selectedRecord.paid_amount, selectedRecord.currency) }}</span>
                                </p>
                            </div>
                            <div
                                class="rounded-2xl px-4 py-3"
                                :class="previousDueAmount > 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-gray-50 text-gray-500'"
                            >
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">Due</p>
                                <p class="mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">
                                    <span class="amount-text">{{ money(previousDueAmount, selectedRecord.currency) }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div v-else class="rounded-3xl border border-dashed border-gray-200 bg-white px-6 py-16 text-center text-sm text-gray-400 shadow-sm">
                        Select a booking to view its payment summary.
                    </div>
                </section>

                <section>
                    <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="mb-5">
                            <h2 class="text-lg font-bold text-gray-900">Receive Payment</h2>
                            <p class="text-sm text-gray-500">Set customer price and cost, then record a full or partial collection.</p>
                        </div>

                        <form @submit.prevent="submitPayment" class="space-y-4">
                            <div v-if="!selectedRecord" class="rounded-2xl border border-dashed border-gray-200 px-4 py-6 text-sm text-gray-500">
                                Select a booking first to record payment.
                            </div>

                            <template v-else>

                                <!-- Nothing can be collected: say so loudly, and close the form. -->
                                <div v-if="collectionBlocked" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3">
                                    <p class="flex items-center gap-2 text-sm font-bold text-rose-800">
                                        <font-awesome-icon icon="ban" class="h-3.5 w-3.5" />
                                        {{ collectionBlockedTitle }}
                                    </p>
                                    <p class="mt-1 text-xs text-rose-700">{{ collectionBlockedReason }}</p>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Customer Total</label>
                                        <input
                                            v-model="paymentForm.total_amount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Price before VAT. Comes from the booking form, and can be set here.</p>
                                        <p v-if="paymentForm.errors.total_amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.total_amount }}</p>
                                        <p v-if="isPricingLocked" class="mt-1 text-xs text-amber-700">
                                            Set by invoice {{ selectedRecord.invoice_no }} — change the invoice to change the price.
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">VAT (%)</label>
                                        <input
                                            v-model="paymentForm.vat_rate"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Added on top of the price, and carried to the invoice.</p>
                                        <p v-if="paymentForm.errors.vat_rate" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.vat_rate }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Cost</label>
                                        <input
                                            v-model="paymentForm.cost_amount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">What we pay the supplier.</p>
                                        <p v-if="paymentForm.errors.cost_amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.cost_amount }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payable</label>
                                        <input
                                            :value="money(previousDueAmount, selectedRecord.currency)"
                                            type="text"
                                            readonly
                                            class="w-full cursor-not-allowed rounded-2xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-600"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Outstanding due before this payment.</p>
                                        <p v-if="nothingCollectable" class="mt-1 text-xs text-red-600">
                                            {{ nothingCollectableReason }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Pay</label>
                                        <input
                                            v-model="paymentForm.amount"
                                            :disabled="collectionBlocked"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Type the amount the customer is paying now. Leave it 0 to save the price only — the full amount stays due.</p>
                                        <p v-if="paymentForm.errors.amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.amount }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Method</label>
                                        <select
                                            v-model="paymentForm.payment_method"
                                            :disabled="collectionBlocked"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        >
                                            <option value="">Select method</option>
                                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ method }}</option>
                                        </select>
                                        <p v-if="paymentForm.errors.payment_method" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_method }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Date</label>
                                        <input
                                            v-model="paymentForm.payment_date"
                                            :disabled="collectionBlocked"
                                            type="date"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                        <p v-if="paymentForm.errors.payment_date" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_date }}</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">VAT Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-800">{{ money(liveVatAmount, selectedRecord.currency) }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">{{ Number(liveVatRate) || 0 }}% of the price</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Amount With VAT</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-900">{{ money(liveTotalWithVat, selectedRecord.currency) }}</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Paid Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-emerald-700">{{ money(livePaidAmount, selectedRecord.currency) }}</p>
                                        <p v-if="Number(paymentForm.amount || 0) > 0" class="mt-0.5 text-[11px] text-gray-400">incl. this payment {{ money(paymentForm.amount, selectedRecord.currency) }}</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Due After This Payment</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-amber-700">{{ money(liveDueAmount, selectedRecord.currency) }}</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-800">{{ money(liveNetTotal, selectedRecord.currency) }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">Before VAT</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Notes</label>
                                    <textarea
                                        v-model="paymentForm.notes"
                                            :disabled="collectionBlocked"
                                        rows="3"
                                        class="w-full resize-none rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        placeholder="Optional notes about this collection..."
                                    />
                                    <p v-if="paymentForm.errors.notes" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.notes }}</p>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="paymentForm.processing || collectionBlocked || (isPricingLocked && !hasPayment)"
                                    class="inline-flex items-center gap-2 rounded-full bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af] disabled:opacity-60"
                                >
                                    <font-awesome-icon v-if="paymentForm.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                                    {{ hasPayment || isPricingLocked ? 'Record Payment' : 'Save Price (No Payment)' }}
                                </button>
                            </template>
                        </form>
                    </div>
                </section>
            </div>

            <section v-if="selectedRecord" class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Payment History</h2>
                        <p class="text-sm text-gray-500">Every entry shows the due before and after the transaction.</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                        {{ selectedRecord.payment_history?.length || 0 }} transaction(s)
                    </span>
                </div>

                <div v-if="!selectedRecord.payment_history?.length" class="rounded-2xl border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-400">
                    No payment collection recorded yet.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Previous Due</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Remaining Due</th>
                                <th class="px-4 py-3">Method</th>
                                <th class="px-4 py-3">Source</th>
                                <th class="px-4 py-3">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="payment in selectedRecord.payment_history" :key="payment.id" class="hover:bg-gray-50/60">
                                <td class="px-4 py-3 font-semibold text-gray-900">{{ payment.sequence }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ formatDate(payment.payment_date) }}</td>
                                <td class="amount-text px-4 py-3 font-semibold text-amber-700">{{ money(payment.previous_due, selectedRecord.currency) }}</td>
                                <td class="px-4 py-3 font-semibold" :class="payment.type === 'refund' ? 'text-red-600' : 'text-emerald-700'">
                                    {{ payment.type === 'refund' ? '' : '+' }}<span class="amount-text">{{ money(payment.amount, selectedRecord.currency) }}</span>
                                </td>
                                <td class="amount-text px-4 py-3 font-semibold text-blue-700">{{ money(payment.remaining_due, selectedRecord.currency) }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ payment.payment_method || '—' }}</td>
                                <td class="px-4 py-3 capitalize text-gray-600">{{ payment.source || '—' }}</td>
                                <td class="max-w-xs px-4 py-3 text-gray-500">{{ payment.notes || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';
import { paymentStatus } from '@/Composables/paymentStatus';

const props = defineProps({
    module: Object,
    records: Array,
    selectedRecord: Object,
    selectedRecordId: Number,
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const search = ref('');
const showRecordDropdown = ref(false);
const recordDropdownRef = ref(null);

const paymentMethods = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket', 'Upay', 'Card', 'Other'];

const paymentForm = useForm({
    record_id: props.selectedRecord?.id ?? '',
    total_amount: props.selectedRecord?.total_amount ?? 0,
    cost_amount: props.selectedRecord?.cost_amount ?? 0,
    vat_rate: '',
    amount: '',
    payment_method: 'Cash',
    payment_date: new Date().toISOString().split('T')[0],
    notes: '',
});

/** Once invoiced, the invoice decides the price; before that it is set here. */
const isPricingLocked = computed(() => props.selectedRecord?.invoiced_amount != null);

const round2 = (value) => Math.round((Number(value) || 0) * 100) / 100;

const liveNetTotal = computed(() => round2(isPricingLocked.value
    ? props.selectedRecord?.fare_amount
    : paymentForm.total_amount));

const liveVatRate = computed(() => isPricingLocked.value
    ? Number(props.selectedRecord?.vat_rate || 0)
    : Number(paymentForm.vat_rate || 0));

const liveVatAmount = computed(() => round2(liveNetTotal.value * liveVatRate.value / 100));

const liveTotalWithVat = computed(() => {
    const invoiced = props.selectedRecord?.invoiced_amount;

    return invoiced !== null && invoiced !== undefined
        ? round2(invoiced)
        : round2(liveNetTotal.value + liveVatAmount.value);
});

const previousDueAmount = computed(() => {
    const paid = Number(props.selectedRecord?.paid_amount || 0);

    return Math.max(0, round2(liveTotalWithVat.value - paid));
});

/**
 * A booking can be invoiced yet owe nothing — the invoice bills zero for it, or
 * a credit note gave it back. Say which, instead of showing a bare 0.00.
 */
const nothingCollectable = computed(() => Boolean(props.selectedRecord)
    && isPricingLocked.value
    && previousDueAmount.value <= 0
    && Number(props.selectedRecord?.paid_amount || 0) <= 0
    && liveNetTotal.value > 0);

/**
 * A booking only owes something once a price exists — typed here, or set by an
 * invoice. Until then its due is 0 simply because nobody has priced it yet, and
 * that must not be mistaken for "already settled".
 */
const isPriced = computed(() => isPricingLocked.value
    || liveTotalWithVat.value > 0
    || Number(props.selectedRecord?.paid_amount || 0) > 0
    || Number(props.selectedRecord?.credited_amount || 0) > 0);

/** A refunded, zero-billed or settled booking cannot take money, so the form closes. */
const collectionBlocked = computed(() => Boolean(props.selectedRecord)
    && isPriced.value
    && previousDueAmount.value <= 0);

const collectionBlockedTitle = computed(() => {
    if (Number(props.selectedRecord?.credited_amount || 0) > 0) return 'Refunded — no payment can be taken';
    if (nothingCollectable.value) return 'Nothing to collect on this booking';

    return 'This booking is fully paid';
});

const collectionBlockedReason = computed(() => {
    const record = props.selectedRecord;
    const invoiceNo = record?.invoice_no ? `Invoice ${record.invoice_no}` : 'The invoice';

    if (Number(record?.credited_amount || 0) > 0) {
        return `${invoiceNo} was credited back to the customer, so this booking owes nothing. Raise a new invoice if it is being sold again.`;
    }

    if (nothingCollectable.value) return nothingCollectableReason.value;

    return 'The full amount has already been collected.';
});

const nothingCollectableReason = computed(() => {
    const record = props.selectedRecord;
    const invoiceNo = record?.invoice_no ? `Invoice ${record.invoice_no}` : 'The invoice';

    if (Number(record?.credited_amount || 0) > 0) {
        return `${invoiceNo} has been credited back, so nothing is owed on this booking.`;
    }

    return `${invoiceNo} bills nothing for this booking. Open the invoice and set its amount to collect against it.`;
});

const recordPaymentStatus = computed(() => paymentStatus({
    due: previousDueAmount.value,
    paid: Number(props.selectedRecord?.paid_amount || 0),
    refunded: Number(props.selectedRecord?.credited_amount || 0) > 0,
    priced: isPriced.value,
}));

/** Pay left at 0 saves the price only; the full amount stays due. */
const hasPayment = computed(() => Number(paymentForm.amount || 0) > 0);

/** Saved payment state of a booking in the search list. */
function listPaymentStatus(record) {
    const paid = Number(record.paid_amount || 0);
    const credited = Number(record.credited_amount || 0);

    return paymentStatus({
        due: Number(record.due_amount || 0),
        paid,
        refunded: credited > 0,
        priced: record.invoiced_amount != null || Number(record.total_amount || 0) > 0 || paid > 0 || credited > 0,
    });
}

const livePaidAmount = computed(() => round2(Number(props.selectedRecord?.paid_amount || 0) + Number(paymentForm.amount || 0)));
const liveDueAmount = computed(() => Math.max(0, previousDueAmount.value - Number(paymentForm.amount || 0)));

const filteredRecords = computed(() => {
    const query = (search.value || '').trim().toLowerCase();

    if (!query) return props.records || [];

    return (props.records || []).filter((record) => [
        record.display_name,
        record.booking_ref,
        record.detail,
        record.client_name,
    ].some((value) => String(value ?? '').toLowerCase().includes(query)));
});

watch(
    () => props.selectedRecord,
    (record) => {
        paymentForm.record_id = record?.id ?? '';
        paymentForm.total_amount = Number(record?.fare_amount) > 0 ? record.fare_amount : '';
        paymentForm.cost_amount = Number(record?.cost_amount) > 0 ? record.cost_amount : '';
        paymentForm.vat_rate = Number(record?.vat_rate) > 0 ? record.vat_rate : '';
        // Left empty on purpose: staff type what the customer actually pays.
        paymentForm.amount = '';
        paymentForm.payment_method = 'Cash';
        paymentForm.notes = '';
    },
    { immediate: true }
);

watch(
    () => props.selectedRecordId,
    () => {
        if (props.selectedRecord) {
            search.value = props.selectedRecord.display_name || '';
        }
    },
    { immediate: true }
);

function selectRecord(recordId) {
    showRecordDropdown.value = false;
    router.get(`/${props.module.slug}/payments`, { record_id: recordId }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function submitPayment() {
    if (!props.selectedRecord) return;

    paymentForm.post(`/${props.module.slug}/payments`, {
        preserveScroll: true,
    });
}

function money(value, currency = 'BDT') {
    const formatted = new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

    return currency === 'BDT' ? `${formatted}` : `${currency || 'BDT'} ${formatted}`;
}

function formatDate(value) {
    if (!value) return '—';

    return new Date(value).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function handleOutsideClick(event) {
    if (recordDropdownRef.value && !recordDropdownRef.value.contains(event.target)) {
        showRecordDropdown.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleOutsideClick);
});
</script>
