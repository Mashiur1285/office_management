<template>
    <Head :title="`${record.booking_ref} — ${title}`" />

    <div class="px-4 py-8 md:px-6 lg:px-8 bg-[#f5f6f8] min-h-screen text-gray-800 font-sans">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-8">
            <div>
                <Link :href="`/${routeBase}`" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-2 mb-3">
                    <font-awesome-icon icon="arrow-left" class="w-3 h-3" /> Back to {{ title }}
                </Link>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-[30px] font-bold text-gray-900 tracking-tight leading-none">{{ heading }}</h1>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold" :class="statusClass">{{ statusLabel }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold capitalize" :class="paymentClass">{{ record.payment_status }}</span>
                </div>
                <p class="text-sm text-gray-500 mt-2 font-mono">{{ record.booking_ref }}</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <Link :href="`/${routeBase}/${record.id}/edit`" class="pill">
                    <font-awesome-icon icon="pen-to-square" class="w-3.5 h-3.5" /> Edit
                </Link>
            </div>
        </div>

        <div v-if="flash.success" class="mb-6 flex items-center gap-3 rounded-[16px] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm">
            <font-awesome-icon icon="check-circle" class="w-5 h-5" />
            <span>{{ flash.success }}</span>
        </div>

        <div class="space-y-6">
            <slot />

            <!-- Commercials -->
            <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-5">
                    <font-awesome-icon icon="coins" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Commercials</h2>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                    <DetailItem label="Currency" :value="record.currency" />
                    <DetailItem label="Exchange Rate" :value="Number(record.exchange_rate)" />
                    <DetailItem label="Purchase Price" :value="`${record.currency} ${money(record.purchase_price)}`" />
                    <DetailItem label="Selling Price" :value="`${record.currency} ${money(record.selling_price)}`" />
                    <DetailItem label="Service Charge" :value="`${record.currency} ${money(record.service_charge)}`" />
                    <DetailItem label="Additional Charge" :value="`${record.currency} ${money(record.additional_charge)}`" />
                    <DetailItem label="Discount" :value="`${record.currency} ${money(record.discount)}`" />
                    <DetailItem label="Refund" :value="`${record.currency} ${money(record.refund_amount)}`" />
                </div>
            </section>

            <!-- Sourcing & referral -->
            <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-5">
                    <font-awesome-icon icon="handshake" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Sourcing &amp; Referral</h2>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                    <DetailItem label="Contact Type" :value="titleize(record.contact_type)" />
                    <DetailItem label="Agent" :value="record.agent?.name" />
                    <DetailItem label="Supplier" :value="record.supplier_name" />
                    <DetailItem label="Supplier Phone" :value="record.supplier_phone" />
                    <DetailItem v-if="'paid_to_supplier' in record" label="Paid to Supplier" :value="record.paid_to_supplier" />
                    <DetailItem v-if="'supplier_paid_at' in record" label="Supplier Paid On" :value="formatDate(record.supplier_paid_at)" />
                    <DetailItem label="Referrer" :value="record.referrer_name" />
                    <DetailItem label="Referrer Phone" :value="record.referrer_phone" />
                    <DetailItem label="Referrer Commission" :value="money(record.referrer_commission)" />
                    <DetailItem label="Commission Status" :value="titleize(record.referrer_commission_status)" />
                    <DetailItem label="Disbursement Method" :value="record.referrer_disbursement_method" />
                    <DetailItem label="Paid to Referrer On" :value="formatDate(record.referrer_paid_at)" />
                </div>
            </section>

            <!-- Notes & attachments -->
            <section v-if="record.notes || record.attachments?.length" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-5">
                    <font-awesome-icon icon="file-lines" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Notes &amp; Documents</h2>
                </div>
                <p v-if="record.notes" class="text-sm text-gray-700 whitespace-pre-line mb-4">{{ record.notes }}</p>
                <div v-if="record.attachments?.length" class="flex flex-wrap gap-2">
                    <a
                        v-for="file in record.attachments"
                        :key="file.path"
                        :href="file.url"
                        target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-100"
                    >
                        <font-awesome-icon icon="file" class="w-3 h-3" />
                        {{ file.name }}
                    </a>
                </div>
            </section>

            <p class="text-xs text-gray-400 px-1">
                Created {{ formatDate(record.created_at) }}
                <template v-if="record.creator"> by {{ record.creator.name }}</template>
                · Last updated {{ formatDate(record.updated_at) }}
            </p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import DetailItem from './DetailItem.vue';

const props = defineProps({
    record:    { type: Object, required: true },
    routeBase: { type: String, required: true },
    title:     { type: String, required: true },
    heading:   { type: String, required: true },
    statuses:  { type: Object, default: () => ({}) },
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});

const statusLabel = computed(() => props.statuses[props.record.status] ?? props.record.status);

const STATUS_TONES = {
    green:  'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
    blue:   'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
    amber:  'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
    red:    'bg-red-50 text-red-700 ring-1 ring-red-200',
    gray:   'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
};

const statusClass = computed(() => {
    const status = props.record.status;
    if (['approved', 'confirmed', 'completed', 'delivered', 'checked_out'].includes(status)) return STATUS_TONES.green;
    if (['rejected', 'cancelled', 'no_show'].includes(status)) return STATUS_TONES.red;
    if (['submitted', 'under_process', 'in_progress', 'ongoing', 'dispatched', 'checked_in'].includes(status)) return STATUS_TONES.blue;
    if (['documents_pending', 'pending', 'quoted'].includes(status)) return STATUS_TONES.amber;
    return STATUS_TONES.gray;
});

const paymentClass = computed(() => ({
    paid:     STATUS_TONES.green,
    partial:  STATUS_TONES.amber,
    unpaid:   STATUS_TONES.red,
    refunded: STATUS_TONES.gray,
}[props.record.payment_status] ?? STATUS_TONES.gray));

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function titleize(value) {
    if (! value) return '—';
    return String(value).replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}
</script>

<style scoped>
.pill { @apply bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-full text-sm font-semibold hover:bg-gray-50 transition flex items-center gap-2 shadow-sm w-fit; }
</style>
