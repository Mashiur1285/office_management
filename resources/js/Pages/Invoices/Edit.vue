<template>
    <Head title="Edit Invoice" />

    <div class="space-y-6">
        <div
            v-if="toastVisible"
            class="fixed right-6 top-6 z-50 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg"
        >
            {{ toastMessage }}
        </div>
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Edit Invoice</h1>
                <p class="text-sm text-gray-600">Update invoice details and regenerate PDF.</p>
            </div>
            <Link
                :href="route('invoices.index')"
                class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm"
            >
                Back to list
            </Link>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div
                v-if="Object.keys(form.errors).length"
                class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800"
            >
                <p class="font-bold">This invoice could not be saved:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li v-for="(message, key) in form.errors" :key="key">{{ message }}</li>
                </ul>
            </div>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Invoice Info</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <FormGroup label="Invoice Number">
                        <input
                            :value="props.invoice.invoice_no"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 font-semibold"
                        />
                    </FormGroup>
                    <FormGroup label="Invoice Date">
                    <input
                        :value="props.invoice.invoice_date"
                        readonly
                        class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700"
                    />
                </FormGroup>
                    <FormGroup v-if="!billsBookings" label="Payment Method" :error="form.errors.payment_method">
                        <select
                            v-model="form.payment_method"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                        >
                            <option value="" disabled>Select method</option>
                            <option value="Cash">Cash</option>
                            <option value="Bank">Bank</option>
                            <option value="Mobile">Mobile</option>
                        </select>
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Client Info</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <FormGroup label="Client Name" :error="form.errors.client_id">
                        <SearchableSelect
                            v-model="form.client_id"
                            :options="clients"
                            placeholder="Select client"
                            @change="handleClientChange"
                        />
                    </FormGroup>
                    <FormGroup label="Organization Name" :error="form.errors.organization_name">
                        <input
                            v-model="form.organization_name"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Organization name"
                        />
                    </FormGroup>
                    <FormGroup label="Passport Number">
                        <input
                            v-model="form.client_passport"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Mobile Number">
                        <input
                            v-model="form.client_mobile"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Agent Name">
                        <input
                            v-model="form.client_agent"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Client Email" :error="form.errors.client_email">
                        <input
                            v-model="form.client_email"
                            type="email"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Client email"
                        />
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Notes</h2>
                <div class="grid gap-4 md:grid-cols-2">


                </div>
                <div class="mt-4">
                    <FormGroup label="Description (Optional)" :error="form.errors.description">
                        <textarea
                            v-model="form.description"
                            rows="5"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Service details or notes"
                        ></textarea>
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Invoice Items</h2>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800"
                        @click="addItem"
                    >
                        <font-awesome-icon icon="circle-plus" />
                        Add Row
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <p v-if="form.errors.items" class="mb-3 text-sm text-red-600">{{ form.errors.items }}</p>

                    <p v-if="servicesLoading" class="mb-4 text-sm text-gray-500">Looking up this client's bookings…</p>
                    <p v-else-if="servicesError" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ servicesError }}</p>

                    <div v-else-if="clientServices.length" class="mb-5 rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-sky-900">
                                    {{ clientServices.length }} booking{{ clientServices.length > 1 ? 's' : '' }} on this client
                                </p>
                                <p class="text-xs text-sky-700 mt-0.5">
                                    <span class="amount-text">{{ money(servicesTotal) }}</span> total · <span class="amount-text">{{ money(servicesPaid) }}</span> already paid
                                </p>
                            </div>
                            <button
                                v-if="missingServices.length"
                                type="button"
                                class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700"
                                @click="addMissingServices"
                            >
                                <font-awesome-icon icon="circle-plus" />
                                Add {{ missingServices.length }} missing to invoice
                            </button>
                            <span v-else class="text-xs font-semibold text-emerald-700">Every booking is already billed</span>
                        </div>

                        <ul class="mt-3 space-y-1.5 border-t border-sky-100 pt-3">
                            <li
                                v-for="service in clientServices"
                                :key="`${service.key}-${service.id}`"
                                class="flex flex-wrap items-center gap-2 text-xs text-sky-900"
                            >
                                <font-awesome-icon :icon="service.icon" class="w-3 h-3 text-sky-500" />
                                <span class="font-semibold">{{ service.category_label }}</span>
                                <span class="text-sky-700">{{ service.name }}</span>
                                <span v-if="service.booking_ref" class="text-sky-500">{{ service.booking_ref }}</span>
                                <span class="amount-text ml-auto font-semibold">{{ money(service.total_amount) }}</span>
                                <span
                                    v-if="service.is_settled"
                                    class="rounded-md border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                    title="Already fully paid"
                                >
                                    Paid
                                </span>
                                <span
                                    v-if="service.is_invoiced"
                                    class="rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700"
                                    :title="`Already billed on ${service.invoices.map(i => i.invoice_no).join(', ')}`"
                                >
                                    Invoiced {{ service.invoices.map(i => i.invoice_no).filter(Boolean).join(', ') }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                            <tr>
                                <th class="px-3 py-2">SL</th>
                                <th class="px-3 py-2">Service Description</th>
                                <th class="px-3 py-2">Cost Head</th>
                                <th class="px-3 py-2">Qty</th>
                                <th class="px-3 py-2">Unit Price</th>
                                <th class="px-3 py-2">Discount</th>
                                <th class="px-3 py-2">VAT %</th>
                                <th class="px-3 py-2 text-right">VAT Amt</th>
                                <th class="px-3 py-2 text-right">Total Amount With VAT</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in form.items" :key="index" class="border-b">
                                <td class="px-3 py-2 font-semibold text-gray-700">{{ index + 1 }}</td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.service_description"
                                        class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        placeholder="Service description"
                                    />
                                    <p v-if="form.errors[`items.${index}.service_description`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.service_description`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <select
                                        v-model="item.subcategory"
                                        class="w-44 rounded-xl border border-gray-200 px-2 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                    >
                                        <option value="">— Select head —</option>
                                        <optgroup v-for="group in headGroups" :key="group.label" :label="group.label">
                                            <option v-for="head in group.heads" :key="head.id" :value="head.name">
                                                {{ head.name }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <p class="mt-1 text-[11px] text-gray-500">Where this line's income is recorded.</p>
                                    <p v-if="form.errors[`items.${index}.subcategory`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.subcategory`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.quantity"
                                        type="number"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        placeholder="1"
                                    />
                                    <p v-if="form.errors[`items.${index}.quantity`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.quantity`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.unit_price"
                                        type="number"
                                        min="0"
                                        step="1"
                                        inputmode="numeric"
                                        :readonly="isFromBooking(item)"
                                        :title="isFromBooking(item) ? 'Set on the booking\u2019s payment page' : ''"
                                        class="w-full rounded-xl border px-3 py-2 text-sm transition-all"
                                        :class="isFromBooking(item)
                                            ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                            : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                                        placeholder="0.00"
                                    />
                                    <p v-if="isFromBooking(item)" class="mt-1 text-[11px] text-amber-700">
                                        From the booking
                                    </p>
                                    <p v-if="form.errors[`items.${index}.unit_price`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.unit_price`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <select
                                            v-model="item.discount_type"
                                            class="w-24 rounded-xl border border-gray-200 px-2 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        >
                                            <option value="percent">%</option>
                                            <option value="amount"></option>
                                        </select>
                                        <input
                                            v-model="item.discount_value"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        <span class="amount-text">{{ money(itemCalculations[index].discountAmount) }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.vat_rate"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :readonly="isFromBooking(item)"
                                        :title="isFromBooking(item) ? 'Set on the booking\u2019s payment page' : ''"
                                        class="w-full rounded-xl border px-3 py-2 text-sm transition-all"
                                        :class="isFromBooking(item)
                                            ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                            : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                                        placeholder="0"
                                    />
                                </td>
                                <td class="px-3 py-2 text-right text-gray-700">
                                    <span class="amount-text">{{ money(itemCalculations[index].vatAmount) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right font-semibold text-gray-900">
                                    <span class="amount-text">{{ money(itemCalculations[index].lineTotal) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        class="text-red-600 hover:text-red-700"
                                        @click="removeItem(index)"
                                        v-if="form.items.length > 1"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Payment Summary</h2>
                <div class="grid gap-4 md:grid-cols-3">
                    <FormGroup label="Subtotal">
                        <input
                            :value="money(subtotal)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Discount Total">
                        <input
                            :value="money(discountTotal)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="VAT Amount">
                        <input
                            :value="money(vatAmount)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Total Amount">
                        <input
                            :value="money(totalAmount)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 font-semibold"
                        />
                    </FormGroup>
                    <FormGroup
                        label="Paid Amount"
                        :error="form.errors.paid_amount"
                        labelClass="text-sm font-semibold text-blue-700"
                    >
                        <input
                            v-model="form.paid_amount"
                            type="number"
                            min="0"
                            step="0.01"
                            :readonly="billsBookings"
                            :title="billsBookings ? 'Collected on the booking payment pages' : ''"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm transition-all"
                            :class="billsBookings
                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-700'
                                : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                            placeholder="0.00"
                        />
                        <p v-if="billsBookings" class="mt-1 text-xs text-amber-700">
                            Already collected on the bookings. Money is taken on each booking's payment page, not here.
                        </p>
                    </FormGroup>
                    <FormGroup label="Due Amount">
                        <input
                            :value="money(dueAmount)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup v-if="!billsBookings" label="Payment Date" :error="form.errors.payment_date">
                        <input
                            v-model="form.payment_date"
                            type="date"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                        />
                    </FormGroup>
                    <FormGroup label="Status">
                        <input
                            :value="paymentStatusLabel"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Terms & Conditions</h2>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" value="default" v-model="form.terms_type" />
                        Default
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" value="custom" v-model="form.terms_type" />
                        Custom
                    </label>
                </div>
                <textarea
                    v-model="form.terms_text"
                    rows="6"
                    class="mt-4 w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                    :readonly="form.terms_type === 'default'"
                ></textarea>
                <p v-if="form.errors.terms_text" class="mt-2 text-sm text-red-600">
                    {{ form.errors.terms_text }}
                </p>
            </section>

            <div class="flex items-center justify-end gap-3">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-full bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#154130] transition-colors shadow-sm"
                    :disabled="form.processing"
                >
                    <span v-if="!form.processing">Update & Regenerate PDF</span>
                    <span v-else>Updating...</span>
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import axios from 'axios';

const props = defineProps({
    invoice: Object,
    clients: Array,
    agents: Array,
    subcategories: Array,
    defaultTerms: String,
});

const initialClient = props.clients.find(item => item.id === props.invoice.client_id) || {};

const form = useForm({
    client_id: props.invoice.client_id,
    organization_name: props.invoice.organization_name || '',
    client_passport: initialClient.passport_number || '',
    client_mobile: props.invoice.client_mobile || '',
    client_agent: initialClient.agent_name || '',
    client_email: props.invoice.client_email || '',
    service_category: props.invoice.service_category,
    service_type: props.invoice.service_type,
    description: props.invoice.description || '',
    terms_type: props.invoice.terms_type || 'default',
    terms_text: props.invoice.terms_text || props.defaultTerms,
    paid_amount: props.invoice.paid_amount || '',
    payment_date: props.invoice.payment_date || '',
    payment_method: props.invoice.payment_method || '',
    items: props.invoice.items.length > 0 ? props.invoice.items : [
        { source_type: null, source_id: null, service_description: '', subcategory: '', quantity: '1', unit_price: '', discount_type: 'percent', discount_value: '', vat_rate: '' },
    ],
});

const serviceLabels = {
    travel_tourism: 'Travel and Tourism',
    manpower_exporting: 'Manpower Exporting',
    student_package: 'Student Package',
    other_income: 'Other Income',
};

/** Every income head, grouped by the service it belongs to. */
const headGroups = computed(() => Object.entries(serviceLabels)
    .map(([category, label]) => ({
        label,
        heads: (props.subcategories || []).filter(head => head.category === category),
    }))
    .filter(group => group.heads.length));

/**
 * A line billing a booking shows the booking's money and cannot change it —
 * the price is set on that booking's payment page, so the two never disagree.
 */
/**
 * An invoice that bills bookings never takes money itself: it is collected on
 * each booking's payment page, and shown here.
 */
const billsBookings = computed(() => form.items.some(item => item.source_type && item.source_id));

const isFromBooking = (item) => Boolean(item?.source_type && item?.source_id);

const itemCalculations = computed(() => {
    return form.items.map(item => {
        const qty = parseFloat(item.quantity) || 0;
        const price = parseFloat(item.unit_price) || 0;
        const baseAmount = qty * price;
        const discountValue = parseFloat(item.discount_value) || 0;
        const discountAmount = item.discount_type === 'amount'
            ? discountValue
            : (baseAmount * discountValue) / 100;
        const safeDiscount = Math.min(baseAmount, Math.max(0, discountAmount));
        const taxable = Math.max(0, baseAmount - safeDiscount);
        const vatRate = parseFloat(item.vat_rate) || 0;
        const vatAmount = (taxable * vatRate) / 100;
        const lineTotal = taxable + vatAmount;

        return {
            baseAmount,
            discountAmount: safeDiscount,
            vatAmount,
            lineTotal,
        };
    });
});

const subtotal = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.baseAmount, 0);
});

const discountTotal = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.discountAmount, 0);
});

const vatAmount = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.vatAmount, 0);
});

const totalAmount = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.lineTotal, 0);
});

const paidAmount = computed(() => parseFloat(form.paid_amount) || 0);
const dueAmount = computed(() => Math.max(0, totalAmount.value - paidAmount.value));

const paymentStatusLabel = computed(() => {
    if (paidAmount.value <= 0) return 'Unpaid';
    if (dueAmount.value <= 0) return 'Paid';
    return 'Partial';
});

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const showToast = (message) => {
    toastMessage.value = message;
    toastVisible.value = true;
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 3000);
};

const handleClientChange = () => {
    const client = props.clients.find(item => item.id === form.client_id);
    if (!client) return;
    form.organization_name = client.organization_name || '';
    form.client_email = client.email || '';
    form.client_mobile = client.mobile || '';
    form.client_passport = client.passport_number || '';
    form.client_agent = client.agent_name || '';

    loadClientServices();
};

// ---- The client's existing bookings, offered as extra invoice lines ----
const clientServices = ref([]);
const servicesLoading = ref(false);
const servicesError = ref('');

const servicesTotal = computed(() => clientServices.value.reduce((sum, s) => sum + Number(s.total_amount || 0), 0));
const servicesPaid = computed(() => clientServices.value.reduce((sum, s) => sum + Number(s.paid_amount || 0), 0));

/** Bookings not on this invoice and not billed on any other one. */
const missingServices = computed(() => {
    const present = new Set(
        form.items
            .filter(item => item.source_id)
            .map(item => `${item.source_type}#${item.source_id}`)
    );

    return clientServices.value.filter(
        service => !service.is_invoiced && !present.has(`${service.source_type}#${service.source_id}`)
    );
});

const loadClientServices = async () => {
    clientServices.value = [];
    servicesError.value = '';

    if (!form.client_id) return;

    servicesLoading.value = true;

    try {
        const { data } = await axios.get(route('invoices.client-services', form.client_id), {
            params: { except_invoice: props.invoice.id },
        });
        clientServices.value = data.services ?? [];
    } catch (e) {
        servicesError.value = 'Could not load this client\'s bookings. Add the lines by hand, or try again.';
    } finally {
        servicesLoading.value = false;
    }
};

/**
 * On an existing invoice we only ever add what is missing — replacing the
 * lines would throw away whatever was already billed.
 */
const addMissingServices = () => {
    missingServices.value.forEach(service => {
        form.items.push({
            source_type: service.source_type,
            source_id: service.source_id,
            service_description: service.description,
            // The module this booking came from decides where its income lands.
            subcategory: service.income_head ?? '',
            quantity: '1',
            unit_price: String(service.unit_price ?? service.total_amount ?? 0),
            discount_type: 'percent',
            discount_value: '',
            vat_rate: Number(service.vat_rate) > 0 ? String(service.vat_rate) : '',
        });
    });
};

onMounted(loadClientServices);

const addItem = () => {
    form.items.push({
        source_type: null,
        source_id: null,
        service_description: '',
        subcategory: '',
        quantity: '1',
        unit_price: '',
        discount_type: 'percent',
        discount_value: '',
        vat_rate: '',
    });
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const submit = () => {
    form.put(route('invoices.update', props.invoice.id), {
        onError: (errors) => {
            // Say what actually went wrong. Some checks (a closed accounting
            // period, for one) fail on fields this form never shows, and a
            // generic message leaves the operator with no way forward.
            const messages = Object.values(errors).flat().filter(Boolean);

            if (messages.length) {
                showToast(messages[0]);
            }
        },
    });
};

watch(
    () => form.client_id,
    () => handleClientChange()
);

watch(
    () => form.terms_type,
    (value) => {
        if (value === 'default') {
            form.terms_text = props.defaultTerms;
        }
    }
);

const money = (value) => {
    if (value === null || value === undefined) return '0.00';
    return new Intl.NumberFormat('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
};

const FormGroup = defineComponent({
    name: 'FormGroup',
    props: {
        label: { type: String, default: '' },
        error: { type: String, default: '' },
        hint: { type: String, default: '' },
        labelClass: { type: String, default: '' },
    },
    setup(props, { slots }) {
        const labelClass = props.labelClass || 'text-sm font-medium text-gray-700';
        return () =>
            h(
                'div',
                { class: 'space-y-2', role: 'group' },
                [
                    props.label
                        ? h('label', { class: labelClass }, props.label)
                        : null,
                    slots.default ? slots.default() : null,
                    props.hint ? h('p', { class: 'text-xs text-gray-500' }, props.hint) : null,
                    props.error ? h('p', { class: 'text-xs text-red-600' }, props.error) : null,
                ].filter(Boolean)
            );
    },
});
</script>
