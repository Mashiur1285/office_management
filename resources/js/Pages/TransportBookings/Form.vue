<template>
    <ServiceFormShell
        :form="form"
        :record="record"
        route-base="transport-bookings"
        title="Transport Bookings"
        singular="Booking"
        :next-ref="nextRef"
        :statuses="statuses"
        :agents="agents"
        :purchase="purchase"
        :selling="selling"
        :unit-hint="unitHint"
    >
        <!-- Passenger -->
        <FormSection title="Passenger" icon="user">
            <CustomerFields
                :form="form"
                :clients="clients"
                name-label="Lead Passenger Name"
                :fields="{ name: 'passenger_name', phone: 'passenger_phone', email: 'passenger_email' }"
            />

            <div>
                <label class="label">Number of Passengers <span class="req">*</span></label>
                <input v-model="form.no_of_passengers" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_passengers" class="err">{{ form.errors.no_of_passengers }}</p>
            </div>

            <div>
                <label class="label">Luggage Pieces</label>
                <input v-model="form.luggage_count" type="number" min="0" class="input" />
            </div>
        </FormSection>

        <!-- Service & vehicle -->
        <FormSection title="Service &amp; Vehicle" icon="van-shuttle">
            <div>
                <label class="label">Service Type <span class="req">*</span></label>
                <select v-model="form.service_type" class="input">
                    <option v-for="(label, value) in serviceTypes" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Vehicle Type <span class="req">*</span></label>
                <select v-model="form.transport_type" class="input">
                    <option v-for="(label, value) in transportTypes" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Vehicle Model</label>
                <input v-model="form.vehicle_model" type="text" class="input" placeholder="Toyota Hiace" />
            </div>
            <div>
                <label class="label">Vehicle Number</label>
                <input v-model="form.vehicle_number" type="text" class="input uppercase" placeholder="DHAKA METRO GA 11-2233" />
            </div>
            <div>
                <label class="label">Number of Vehicles <span class="req">*</span></label>
                <input v-model="form.no_of_vehicles" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_vehicles" class="err">{{ form.errors.no_of_vehicles }}</p>
            </div>
            <div>
                <label class="label">Number of Days <span class="req">*</span></label>
                <input v-model="form.no_of_days" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_days" class="err">{{ form.errors.no_of_days }}</p>
            </div>
            <div>
                <label class="label">Driver Name</label>
                <input v-model="form.driver_name" type="text" class="input" />
            </div>
            <div>
                <label class="label">Driver Phone</label>
                <input v-model="form.driver_phone" type="text" class="input" />
            </div>
            <div class="flex flex-col gap-2 justify-end pb-1">
                <label class="toggle">
                    <input v-model="form.with_driver" type="checkbox" class="checkbox" />
                    <span>With driver</span>
                </label>
                <label class="toggle">
                    <input v-model="form.fuel_included" type="checkbox" class="checkbox" />
                    <span>Fuel included</span>
                </label>
            </div>
        </FormSection>

        <!-- Route -->
        <FormSection title="Route &amp; Schedule" icon="route">
            <div>
                <label class="label">Pickup Location <span class="req">*</span></label>
                <input v-model="form.pickup_location" name="pickup_location" type="text" class="input" placeholder="Hazrat Shahjalal Intl Airport, Terminal 2" />
                <p v-if="form.errors.pickup_location" class="err">{{ form.errors.pickup_location }}</p>
            </div>
            <div>
                <label class="label">Dropoff Location</label>
                <input v-model="form.dropoff_location" type="text" class="input" placeholder="Hotel / address" />
            </div>
            <div>
                <label class="label">Flight Number</label>
                <input v-model="form.flight_number" type="text" class="input uppercase" placeholder="BG147" />
                <p class="hint">For airport transfers — helps the driver track delays.</p>
            </div>
            <div>
                <label class="label">Pickup Date <span class="req">*</span></label>
                <input v-model="form.pickup_date" name="pickup_date" type="date" class="input" />
                <p v-if="form.errors.pickup_date" class="err">{{ form.errors.pickup_date }}</p>
            </div>
            <div>
                <label class="label">Pickup Time</label>
                <input v-model="form.pickup_time" type="time" class="input" />
            </div>
            <div>
                <label class="label">Return Date</label>
                <input v-model="form.return_date" name="return_date" type="date" class="input" />
                <p v-if="form.errors.return_date" class="err">{{ form.errors.return_date }}</p>
            </div>
            <div>
                <label class="label">Return Time</label>
                <input v-model="form.return_time" type="time" class="input" />
            </div>
            <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Route Notes</label>
                <textarea v-model="form.route_notes" rows="2" class="input resize-none" placeholder="Stops, meeting point, sign board name…"></textarea>
            </div>
        </FormSection>

        <template #rates>
            <div>
                <label class="label">Cost per Day (Vendor) <span class="req">*</span></label>
                <input v-model="form.cost_per_day" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Per vehicle, per day — what we pay.</p>
            </div>
            <div>
                <label class="label">Rate per Day (Selling) <span class="req">*</span></label>
                <input v-model="form.rate_per_day" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Per vehicle, per day — what we charge.</p>
            </div>
        </template>
    </ServiceFormShell>
</template>

<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ServiceFormShell from '@/Components/Services/ServiceFormShell.vue';
import FormSection from '@/Components/Services/FormSection.vue';
import CustomerFields from '@/Components/Services/CustomerFields.vue';
import { serviceDefaults, toDateInput, today, num } from '@/Composables/useServiceForm';

const props = defineProps({
    record:         Object,
    clients:        Array,
    agents:         Array,
    nextRef:        String,
    statuses:       Object,
    serviceTypes:   Object,
    transportTypes: Object,
});

const form = useForm({
    ...serviceDefaults(props.record, { defaultStatus: 'pending' }),

    passenger_name:   props.record?.passenger_name ?? '',
    passenger_phone:  props.record?.passenger_phone ?? '',
    passenger_email:  props.record?.passenger_email ?? '',
    no_of_passengers: props.record?.no_of_passengers ?? 1,
    luggage_count:    props.record?.luggage_count ?? '',

    service_type:   props.record?.service_type ?? 'airport_pickup',
    transport_type: props.record?.transport_type ?? 'car',
    vehicle_model:  props.record?.vehicle_model ?? '',
    vehicle_number: props.record?.vehicle_number ?? '',
    no_of_vehicles: props.record?.no_of_vehicles ?? 1,
    no_of_days:     props.record?.no_of_days ?? 1,
    with_driver:    props.record?.with_driver ?? true,
    fuel_included:  props.record?.fuel_included ?? true,
    driver_name:    props.record?.driver_name ?? '',
    driver_phone:   props.record?.driver_phone ?? '',

    pickup_location:  props.record?.pickup_location ?? '',
    dropoff_location: props.record?.dropoff_location ?? '',
    pickup_date:      toDateInput(props.record?.pickup_date) || today(),
    pickup_time:      props.record?.pickup_time ?? '',
    return_date:      toDateInput(props.record?.return_date),
    return_time:      props.record?.return_time ?? '',
    flight_number:    props.record?.flight_number ?? '',
    route_notes:      props.record?.route_notes ?? '',

    cost_per_day: num(props.record?.cost_per_day),
    rate_per_day: num(props.record?.rate_per_day),
});

/** Mirrors TransportBooking::deriveSellingPrice(). */
const units    = computed(() => Math.max(1, Number(form.no_of_vehicles) || 1) * Math.max(1, Number(form.no_of_days) || 1));
const purchase = computed(() => num(form.cost_per_day) * units.value);
const selling  = computed(() => num(form.rate_per_day) * units.value);

const unitHint = computed(() => `${Math.max(1, Number(form.no_of_vehicles) || 1)} vehicle(s) × ${Math.max(1, Number(form.no_of_days) || 1)} day(s) = ${units.value} vehicle-day(s)`);
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
.toggle { @apply flex items-center gap-2 text-sm text-gray-700 border border-gray-200 rounded-xl px-3.5 py-2 bg-white cursor-pointer; }
.checkbox { @apply rounded border-gray-300 text-blue-600 focus:ring-blue-500; }
</style>
