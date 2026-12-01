<template>
    <ServiceShowShell
        :record="record"
        route-base="transport-bookings"
        title="Transport Bookings"
        :heading="serviceTypes[record.service_type] ?? record.service_type"
        :statuses="statuses"
    >
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Passenger</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Lead Passenger" :value="record.passenger_name" />
                <DetailItem label="Phone" :value="record.passenger_phone" />
                <DetailItem label="Email" :value="record.passenger_email" />
                <DetailItem label="Passengers" :value="record.no_of_passengers" />
                <DetailItem label="Luggage" :value="record.luggage_count" />
                <DetailItem label="Registered Client" :value="record.client?.name" />
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="van-shuttle" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Vehicle &amp; Route</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Service Type" :value="serviceTypes[record.service_type] ?? record.service_type" />
                <DetailItem label="Vehicle Type" :value="transportTypes[record.transport_type] ?? record.transport_type" />
                <DetailItem label="Vehicle Model" :value="record.vehicle_model" />
                <DetailItem label="Vehicle Number" :value="record.vehicle_number" />
                <DetailItem label="Vehicles" :value="record.no_of_vehicles" />
                <DetailItem label="Days" :value="record.no_of_days" />
                <DetailItem label="With Driver" :value="record.with_driver" />
                <DetailItem label="Fuel Included" :value="record.fuel_included" />
                <DetailItem label="Driver" :value="record.driver_name" />
                <DetailItem label="Driver Phone" :value="record.driver_phone" />
                <DetailItem label="Pickup Location" :value="record.pickup_location" />
                <DetailItem label="Dropoff Location" :value="record.dropoff_location" />
                <DetailItem label="Pickup">
                    {{ formatDate(record.pickup_date) }}<template v-if="record.pickup_time"> · {{ record.pickup_time }}</template>
                </DetailItem>
                <DetailItem label="Return">
                    {{ formatDate(record.return_date) }}<template v-if="record.return_time"> · {{ record.return_time }}</template>
                </DetailItem>
                <DetailItem label="Flight Number" :value="record.flight_number" />
                <DetailItem label="Cost / Day" :value="`${record.currency} ${money(record.cost_per_day)}`" />
                <DetailItem label="Rate / Day" :value="`${record.currency} ${money(record.rate_per_day)}`" />
                <DetailItem label="Route Notes" :value="record.route_notes" wide />
            </div>
        </section>
    </ServiceShowShell>
</template>

<script setup>
import ServiceShowShell from '@/Components/Services/ServiceShowShell.vue';
import DetailItem from '@/Components/Services/DetailItem.vue';

defineProps({
    record:         Object,
    statuses:       Object,
    serviceTypes:   Object,
    transportTypes: Object,
});

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>
