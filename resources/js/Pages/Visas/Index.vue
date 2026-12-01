<template>
    <ServiceIndexShell
        title="Visa Processing"
        subtitle="Track applications from inquiry to visa delivery, with embassy cost vs selling price on every file"
        create-label="New Application"
        hero-label="Total Applications"
        icon="passport"
        accent="violet"
        route-base="visas"
        :records="records"
        :stats="stats"
        :filters="filters"
        :statuses="statuses"
        :extra-keys="['visa_type', 'country']"
        :columns="['Ref / Applicant', 'Destination', 'Type', 'Applied', 'Agent / Referrer', 'Amount', 'Status']"
        search-placeholder="Search by name, passport, ref no, visa no…"
        empty-text="No visa applications yet."
    >
        <template #filters="{ local, apply }">
            <select v-model="local.visa_type" class="filter-select" @change="apply">
                <option value="">All Visa Types</option>
                <option v-for="(label, value) in visaTypes" :key="value" :value="value">{{ label }}</option>
            </select>
        </template>

        <template #row="{ record }">
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-900">{{ record.applicant_name }}</div>
                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ record.booking_ref }}</div>
                <div v-if="record.passport_number" class="text-xs text-gray-500 mt-0.5">{{ record.passport_number }}</div>
                <div v-if="record.no_of_applicants > 1" class="text-[10px] font-bold text-violet-600 bg-violet-50 px-1.5 py-0.5 rounded-full inline-block mt-1">
                    {{ record.no_of_applicants }} applicants
                </div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ record.destination_country }}</div>
                <div v-if="record.embassy_name" class="text-xs text-gray-500 mt-0.5">{{ record.embassy_name }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ visaTypes[record.visa_type] ?? record.visa_type }}</div>
                <div class="text-xs text-gray-500 capitalize mt-0.5">{{ record.entry_type }} entry</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ formatDate(record.application_date) }}</div>
                <div v-if="record.expected_delivery_date" class="text-xs text-gray-500 mt-0.5">
                    Expected {{ formatDate(record.expected_delivery_date) }}
                </div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ record.agent?.name || record.supplier_name || '—' }}</div>
                <div v-if="record.referrer_name" class="text-xs text-gray-500 mt-0.5">Ref: {{ record.referrer_name }}</div>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="amount-text font-semibold text-gray-900">{{ record.currency }} {{ money(record.total_amount) }}</div>
                <div v-if="record.due_amount > 0" class="amount-text text-xs text-red-600 font-semibold mt-0.5">Due {{ money(record.due_amount) }}</div>
                <div v-else class="text-xs text-emerald-600 font-semibold mt-0.5">Paid</div>
            </td>
            <td class="px-5 py-4">
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold" :class="statusClass(record.status)">
                    {{ statuses[record.status] ?? record.status }}
                </span>
            </td>
        </template>
    </ServiceIndexShell>
</template>

<script setup>
import ServiceIndexShell from '@/Components/Services/ServiceIndexShell.vue';

defineProps({
    records:   Object,
    stats:     Object,
    filters:   Object,
    statuses:  Object,
    visaTypes: Object,
});

function money(value) {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function statusClass(status) {
    return {
        inquiry:           'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
        documents_pending: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        submitted:         'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        under_process:     'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        approved:          'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        delivered:         'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        rejected:          'bg-red-50 text-red-700 ring-1 ring-red-200',
        cancelled:         'bg-red-50 text-red-700 ring-1 ring-red-200',
    }[status] ?? 'bg-gray-100 text-gray-600';
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
