<template>
    <ServiceIndexShell
        title="Hotel Bookings"
        subtitle="Room reservations with agent net rate vs selling rate, so every booking shows its own margin"
        create-label="New Booking"
        hero-label="Total Bookings"
        icon="hotel"
        accent="teal"
        route-base="hotel-bookings"
        :records="records"
        :stats="stats"
        :filters="filters"
        :statuses="statuses"
        :extra-keys="['booking_type', 'city']"
        :columns="['Ref / Guest', 'Hotel', 'Stay', 'Rooms', 'Agent / Referrer', 'Amount', 'Status']"
        search-placeholder="Search by guest, hotel, confirmation no, city…"
        empty-text="No hotel bookings yet."
    >
        <template #filters="{ local, apply }">
            <select v-model="local.booking_type" class="filter-select" @change="apply">
                <option value="">All Booking Types</option>
                <option value="tourism">Tourism</option>
                <option value="medical">Medical</option>
                <option value="umrah">Umrah</option>
                <option value="hajj">Hajj</option>
                <option value="corporate">Corporate</option>
                <option value="student">Student</option>
            </select>
        </template>

        <template #row="{ record }">
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-900">{{ record.guest_name }}</div>
                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ record.booking_ref }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ record.adults + record.children }} guest(s)</div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ record.hotel_name }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ [record.city, record.country].filter(Boolean).join(', ') || '—' }}</div>
                <div v-if="record.confirmation_no" class="text-xs text-gray-400 font-mono mt-0.5">{{ record.confirmation_no }}</div>
            </td>
            <td class="px-5 py-4 whitespace-nowrap">
                <div class="text-gray-800">{{ formatDate(record.check_in) }}</div>
                <div class="text-xs text-gray-500 mt-0.5">to {{ formatDate(record.check_out) }}</div>
                <div class="text-xs text-gray-400 mt-0.5">{{ record.nights }} night(s)</div>
            </td>
            <td class="px-5 py-4">
                <div class="font-semibold text-gray-800">{{ record.no_of_rooms }} × {{ record.room_type || 'Room' }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ record.meal_plan }}</div>
            </td>
            <td class="px-5 py-4">
                <div class="text-gray-800">{{ record.agent?.name || record.supplier_name || '—' }}</div>
                <div v-if="record.referrer_name" class="text-xs text-gray-500 mt-0.5">Ref: {{ record.referrer_name }}</div>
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
    records:  Object,
    stats:    Object,
    filters:  Object,
    statuses: Object,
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
        pending:     'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        confirmed:   'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        checked_in:  'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        checked_out: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        cancelled:   'bg-red-50 text-red-700 ring-1 ring-red-200',
        no_show:     'bg-red-50 text-red-700 ring-1 ring-red-200',
    }[status] ?? 'bg-gray-100 text-gray-600';
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
