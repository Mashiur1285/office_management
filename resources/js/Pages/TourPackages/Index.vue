<template>
    <ServiceIndexShell
        title="Tour Packages"
        subtitle="Umrah, group tours and custom itineraries — per-pax cost against per-pax price, with the full traveller list"
        create-label="New Package"
        hero-label="Total Packages"
        icon="umbrella-beach"
        accent="rose"
        route-base="tour-packages"
        :records="records"
        :stats="stats"
        :filters="filters"
        :statuses="statuses"
        :extra-keys="['package_type', 'country']"
        :columns="['Ref / Lead Traveller', 'Package', 'Destination', 'Travel Dates', 'Pax', 'Amount', 'Status']"
        search-placeholder="Search by traveller, package, code, destination…"
        empty-text="No tour packages yet."
    >
        <template #filters="{ local, apply }">
            <select v-model="local.package_type" class="filter-select" @change="apply">
                <option value="">All Package Types</option>
                <option v-for="(label, value) in packageTypes" :key="value" :value="value">{{ label }}</option>
            </select>
        </template>

        <template #row="{ record }">
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-900">{{ record.lead_traveller_name }}</div>
                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ record.booking_ref }}</div>
                <div v-if="record.lead_traveller_phone" class="text-xs text-gray-500 mt-0.5">{{ record.lead_traveller_phone }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ record.package_name }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ packageTypes[record.package_type] ?? record.package_type }}</div>
                <div v-if="record.package_code" class="text-xs text-gray-400 font-mono mt-0.5">{{ record.package_code }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ record.destination_country }}</div>
                <div v-if="record.destination_cities" class="text-xs text-gray-500 mt-0.5">{{ record.destination_cities }}</div>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="text-gray-800">{{ formatDate(record.departure_date) }}</div>
                <div v-if="record.return_date" class="text-xs text-gray-500 mt-0.5">to {{ formatDate(record.return_date) }}</div>
                <div class="text-xs text-gray-400 mt-0.5">{{ record.duration_days }}D / {{ record.duration_nights }}N</div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ record.total_pax }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ record.adults }}A · {{ record.children }}C · {{ record.infants }}I</div>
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
    records:      Object,
    stats:        Object,
    filters:      Object,
    statuses:     Object,
    packageTypes: Object,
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
        inquiry:     'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
        quoted:      'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        confirmed:   'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        in_progress: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        completed:   'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        cancelled:   'bg-red-50 text-red-700 ring-1 ring-red-200',
    }[status] ?? 'bg-gray-100 text-gray-600';
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
