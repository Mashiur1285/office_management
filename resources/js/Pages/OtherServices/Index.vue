<template>
    <ServiceIndexShell
        title="Other Services"
        subtitle="Student counseling, manpower, medical tourism, insurance and everything else billed to a customer"
        create-label="New Service"
        hero-label="Total Records"
        icon="screwdriver-wrench"
        accent="emerald"
        route-base="other-services"
        :records="records"
        :stats="stats"
        :filters="filters"
        :statuses="statuses"
        :extra-keys="['category']"
        :columns="['Ref / Customer', 'Category', 'Service', 'Key Detail', 'Service Date', 'Amount', 'Status']"
        search-placeholder="Search by customer, service, institution, employer…"
        empty-text="No service records yet."
    >
        <template #filters="{ local, apply }">
            <select v-model="local.category" class="filter-select" @change="apply">
                <option value="">All Categories</option>
                <option v-for="(label, value) in categories" :key="value" :value="value">{{ label }}</option>
            </select>
        </template>

        <template #row="{ record }">
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-900">{{ record.customer_name }}</div>
                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ record.booking_ref }}</div>
                <div v-if="record.customer_phone" class="text-xs text-gray-500 mt-0.5">{{ record.customer_phone }}</div>
            </td>
            <td class="px-5 py-4">
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                    {{ categories[record.service_category] ?? record.service_category }}
                </span>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ record.service_name }}</div>
                <div v-if="record.no_of_persons > 1" class="text-xs text-gray-500 mt-0.5">{{ record.no_of_persons }} person(s)</div>
            </td>
            <td class="px-5 py-4">
                <template v-if="record.institution_name">
                    <div class="text-gray-800">{{ record.institution_name }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ [record.course_name, record.intake_session].filter(Boolean).join(' · ') }}</div>
                </template>
                <template v-else-if="record.employer_name">
                    <div class="text-gray-800">{{ record.employer_name }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ [record.job_title, record.destination_country].filter(Boolean).join(' · ') }}</div>
                </template>
                <template v-else-if="record.hospital_name">
                    <div class="text-gray-800">{{ record.hospital_name }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ record.treatment_type }}</div>
                </template>
                <template v-else>
                    <div class="text-gray-500">{{ record.destination_country || '—' }}</div>
                </template>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="text-gray-800">{{ formatDate(record.service_date) }}</div>
                <div v-if="record.expected_completion_date" class="text-xs text-gray-500 mt-0.5">
                    Due {{ formatDate(record.expected_completion_date) }}
                </div>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="amount-text font-semibold text-gray-900">{{ record.currency }} {{ money(record.total_amount) }}</div>
                <div v-if="record.due_amount > 0" class="amount-text text-xs text-red-600 font-semibold mt-0.5">Due {{ money(record.due_amount) }}</div>
                <div v-else class="text-xs text-emerald-600 font-semibold mt-0.5">Paid</div>
                <div class="amount-text text-xs text-gray-400 mt-0.5">Profit {{ money(record.gross_profit) }}</div>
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
    records:    Object,
    stats:      Object,
    filters:    Object,
    statuses:   Object,
    categories: Object,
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
        in_progress:       'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        submitted:         'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        approved:          'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        completed:         'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        rejected:          'bg-red-50 text-red-700 ring-1 ring-red-200',
        cancelled:         'bg-red-50 text-red-700 ring-1 ring-red-200',
    }[status] ?? 'bg-gray-100 text-gray-600';
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
