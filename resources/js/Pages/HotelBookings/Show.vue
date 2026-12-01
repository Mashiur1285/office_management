<template>
    <ServiceShowShell
        :record="record"
        route-base="hotel-bookings"
        title="Hotel Bookings"
        :heading="record.hotel_name"
        :statuses="statuses"
    >
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Guest</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Lead Guest" :value="record.guest_name" />
                <DetailItem label="Phone" :value="record.guest_phone" />
                <DetailItem label="Email" :value="record.guest_email" />
                <DetailItem label="Passport No" :value="record.passport_number" />
                <DetailItem label="Adults" :value="record.adults" />
                <DetailItem label="Children" :value="record.children" />
                <DetailItem label="Registered Client" :value="record.client?.name" />
            </div>

            <div v-if="record.additional_guests?.length" class="mt-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">Rooming List</p>
                <table class="w-full text-sm border border-gray-100 rounded-xl overflow-hidden">
                    <thead class="bg-gray-50/60">
                        <tr><th class="th">Name</th><th class="th">Passport No</th><th class="th">Client</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(guest, index) in record.additional_guests" :key="index">
                            <td class="td">{{ guest.name || '—' }}</td>
                            <td class="td">{{ guest.passport_number || '—' }}</td>
                            <td class="td">
                                <Link
                                    v-if="guest.client_id"
                                    :href="`/clients/${guest.client_id}`"
                                    class="inline-flex items-center gap-1 rounded-md border border-sky-100 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 hover:bg-sky-100"
                                >
                                    <font-awesome-icon icon="user" class="w-2.5 h-2.5" />
                                    View
                                </Link>
                                <span v-else class="text-gray-300">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="hotel" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Hotel &amp; Stay</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Hotel" :value="record.hotel_name" />
                <DetailItem label="City" :value="record.city" />
                <DetailItem label="Country" :value="record.country" />
                <DetailItem label="Star Rating" :value="record.star_rating ? `${record.star_rating} Star` : null" />
                <DetailItem label="Confirmation No" :value="record.confirmation_no" />
                <DetailItem label="Booking Source" :value="titleize(record.booking_source)" />
                <DetailItem label="Booking Type" :value="titleize(record.booking_type)" />
                <DetailItem label="Check-In" :value="formatDate(record.check_in)" />
                <DetailItem label="Check-Out" :value="formatDate(record.check_out)" />
                <DetailItem label="Nights" :value="record.nights" />
                <DetailItem label="Rooms" :value="record.no_of_rooms" />
                <DetailItem label="Room Type" :value="titleize(record.room_type)" />
                <DetailItem label="Meal Plan" :value="mealPlans[record.meal_plan] ?? record.meal_plan" />
                <DetailItem label="Free Cancellation Until" :value="formatDate(record.free_cancellation_until)" />
                <DetailItem label="Cost / Night" :value="`${record.currency} ${money(record.cost_per_night)}`" />
                <DetailItem label="Rate / Night" :value="`${record.currency} ${money(record.rate_per_night)}`" />
                <DetailItem label="Address" :value="record.hotel_address" wide />
                <DetailItem label="Special Request" :value="record.special_request" wide />
                <DetailItem label="Cancellation Policy" :value="record.cancellation_policy" wide />
            </div>
        </section>
    </ServiceShowShell>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import ServiceShowShell from '@/Components/Services/ServiceShowShell.vue';
import DetailItem from '@/Components/Services/DetailItem.vue';

defineProps({
    record:    Object,
    statuses:  Object,
    mealPlans: Object,
    roomTypes: Object,
});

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
.th { @apply text-left px-4 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wider; }
.td { @apply px-4 py-2.5 text-gray-700; }
</style>
