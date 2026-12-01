<template>
    <ServiceShowShell
        :record="record"
        route-base="tour-packages"
        title="Tour Packages"
        :heading="record.package_name"
        :statuses="statuses"
    >
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Lead Traveller</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Name" :value="record.lead_traveller_name" />
                <DetailItem label="Phone" :value="record.lead_traveller_phone" />
                <DetailItem label="Email" :value="record.lead_traveller_email" />
                <DetailItem label="Passport No" :value="record.passport_number" />
                <DetailItem label="Registered Client" :value="record.client?.name" />
                <DetailItem label="Address" :value="record.lead_traveller_address" wide />
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="umbrella-beach" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Package</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Package Name" :value="record.package_name" />
                <DetailItem label="Package Code" :value="record.package_code" />
                <DetailItem label="Type" :value="packageTypes[record.package_type] ?? record.package_type" />
                <DetailItem label="Destination" :value="record.destination_country" />
                <DetailItem label="Cities" :value="record.destination_cities" />
                <DetailItem label="Departure" :value="formatDate(record.departure_date)" />
                <DetailItem label="Return" :value="formatDate(record.return_date)" />
                <DetailItem label="Duration" :value="`${record.duration_days}D / ${record.duration_nights}N`" />
                <DetailItem label="Adults" :value="record.adults" />
                <DetailItem label="Children" :value="record.children" />
                <DetailItem label="Infants" :value="record.infants" />
                <DetailItem label="Total Pax" :value="record.total_pax" />
                <DetailItem label="Hotel" :value="record.hotel_details" />
                <DetailItem label="Room Type" :value="record.room_type" />
                <DetailItem label="Meal Plan" :value="record.meal_plan" />
                <DetailItem label="Transport" :value="record.transport_details" />
                <DetailItem label="Visa Included" :value="record.visa_included" />
                <DetailItem label="Air Ticket Included" :value="record.air_ticket_included" />
                <DetailItem label="Insurance Included" :value="record.insurance_included" />
                <DetailItem label="Tour Guide" :value="record.tour_guide_name" />
                <DetailItem label="Guide Phone" :value="record.tour_guide_phone" />
                <DetailItem label="Cost / Pax" :value="`${record.currency} ${money(record.cost_per_pax)}`" />
                <DetailItem label="Price / Pax" :value="`${record.currency} ${money(record.price_per_pax)}`" />
            </div>

            <div v-if="record.inclusions || record.exclusions" class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-6">
                <div v-if="record.inclusions">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-500 mb-2">Inclusions</p>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ record.inclusions }}</p>
                </div>
                <div v-if="record.exclusions">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-red-500 mb-2">Exclusions</p>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ record.exclusions }}</p>
                </div>
            </div>
        </section>

        <section v-if="record.travellers?.length" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="passport" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Traveller List</h2>
            </div>
            <table class="w-full text-sm border border-gray-100 rounded-xl overflow-hidden">
                <thead class="bg-gray-50/60">
                    <tr>
                        <th class="th">#</th>
                        <th class="th">Name</th>
                        <th class="th">Passport No</th>
                        <th class="th">Date of Birth</th>
                        <th class="th">Room</th>
                        <th class="th">Client</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="(traveller, index) in record.travellers" :key="index">
                        <td class="td text-gray-400">{{ index + 1 }}</td>
                        <td class="td font-medium text-gray-800">{{ traveller.name || '—' }}</td>
                        <td class="td">{{ traveller.passport_number || '—' }}</td>
                        <td class="td">{{ formatDate(traveller.date_of_birth) }}</td>
                        <td class="td">{{ traveller.room_type || '—' }}</td>
                        <td class="td">
                            <Link
                                v-if="traveller.client_id"
                                :href="`/clients/${traveller.client_id}`"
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
        </section>

        <section v-if="record.itinerary?.length" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="map-location-dot" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Itinerary</h2>
            </div>
            <ol class="space-y-4">
                <li v-for="(day, index) in record.itinerary" :key="index" class="flex gap-4">
                    <div class="shrink-0 w-12 h-12 rounded-xl bg-rose-50 text-rose-700 flex flex-col items-center justify-center">
                        <span class="text-[9px] font-semibold uppercase leading-none">Day</span>
                        <span class="text-base font-bold leading-none mt-0.5">{{ day.day }}</span>
                    </div>
                    <div class="pt-0.5">
                        <p class="font-semibold text-gray-800">{{ day.title || '—' }}</p>
                        <p v-if="day.description" class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ day.description }}</p>
                    </div>
                </li>
            </ol>
        </section>
    </ServiceShowShell>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import ServiceShowShell from '@/Components/Services/ServiceShowShell.vue';
import DetailItem from '@/Components/Services/DetailItem.vue';

defineProps({
    record:       Object,
    statuses:     Object,
    packageTypes: Object,
});

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>

<style scoped>
.th { @apply text-left px-4 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wider; }
.td { @apply px-4 py-2.5 text-gray-700; }
</style>
