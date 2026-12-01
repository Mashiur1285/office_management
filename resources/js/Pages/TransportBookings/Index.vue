<template>
    <ServiceIndexShell
        title="Transport Bookings"
        subtitle="Airport transfers, city tours and vehicle rentals — vendor cost against customer rate on every trip"
        create-label="New Booking"
        hero-label="Total Bookings"
        icon="van-shuttle"
        accent="amber"
        route-base="transport-bookings"
        :records="records"
        :stats="stats"
        :filters="filters"
        :statuses="statuses"
        :extra-keys="['service_type', 'transport_type']"
        :columns="['Ref / Passenger', 'Service', 'Vehicle', 'Route', 'Pickup', 'Amount', 'Status']"
        search-placeholder="Search by passenger, pickup, vehicle no, driver…"
        empty-text="No transport bookings yet."
    >
        <template #filters="{ local, apply }">
            <select v-model="local.service_type" class="filter-select" @change="apply">
                <option value="">All Services</option>
                <option v-for="(label, value) in serviceTypes" :key="value" :value="value">{{ label }}</option>
            </select>
            <select v-model="local.transport_type" class="filter-select" @change="apply">
                <option value="">All Vehicles</option>
                <option v-for="(label, value) in transportTypes" :key="value" :value="value">{{ label }}</option>
            </select>
        </template>

        <template #row="{ record }">
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-900">{{ record.passenger_name }}</div>
                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ record.booking_ref }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ record.no_of_passengers }} pax</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ serviceTypes[record.service_type] ?? record.service_type }}</div>
                <div v-if="record.flight_number" class="text-xs text-gray-500 mt-0.5">Flight {{ record.flight_number }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ transportTypes[record.transport_type] ?? record.transport_type }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ record.no_of_vehicles }} veh × {{ record.no_of_days }} day(s)</div>
                <div v-if="record.vehicle_number" class="text-xs text-gray-400 font-mono mt-0.5">{{ record.vehicle_number }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ record.pickup_location }}</div>
                <div v-if="record.dropoff_location" class="text-xs text-gray-500 mt-0.5">→ {{ record.dropoff_location }}</div>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="text-gray-800">{{ formatDate(record.pickup_date) }}</div>
                <div v-if="record.pickup_time" class="text-xs text-gray-500 mt-0.5">{{ record.pickup_time }}</div>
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
    records:        Object,
    stats:          Object,
    filters:        Object,
    statuses:       Object,
    serviceTypes:   Object,
    transportTypes: Object,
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
        pending:    'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        confirmed:  'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        dispatched: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        ongoing:    'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        completed:  'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        cancelled:  'bg-red-50 text-red-700 ring-1 ring-red-200',
        no_show:    'bg-red-50 text-red-700 ring-1 ring-red-200',
    }[status] ?? 'bg-gray-100 text-gray-600';
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
