<template>
    <ServiceFormShell
        :form="form"
        :record="record"
        route-base="tour-packages"
        title="Tour Packages"
        singular="Package"
        :next-ref="nextRef"
        :statuses="statuses"
        :agents="agents"
        :purchase="purchase"
        :selling="selling"
        :unit-hint="unitHint"
    >
        <!-- Lead traveller -->
        <FormSection title="Lead Traveller" icon="user">
            <CustomerFields
                :form="form"
                :clients="clients"
                name-label="Lead Traveller Name"
                :fields="{ name: 'lead_traveller_name', phone: 'lead_traveller_phone', email: 'lead_traveller_email', passport: 'passport_number', address: 'lead_traveller_address' }"
            />
        </FormSection>

        <!-- Package -->
        <FormSection title="Package" icon="umbrella-beach">
            <div>
                <label class="label">Package Name <span class="req">*</span></label>
                <input v-model="form.package_name" name="package_name" type="text" class="input" placeholder="7 Days Umrah — Economy" />
                <p v-if="form.errors.package_name" class="err">{{ form.errors.package_name }}</p>
            </div>
            <div>
                <label class="label">Package Code</label>
                <input v-model="form.package_code" type="text" class="input uppercase" placeholder="UMR-ECO-07" />
            </div>
            <div>
                <label class="label">Package Type <span class="req">*</span></label>
                <select v-model="form.package_type" class="input">
                    <option v-for="(label, value) in packageTypes" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Destination Country <span class="req">*</span></label>
                <input v-model="form.destination_country" name="destination_country" type="text" class="input" placeholder="Saudi Arabia" />
                <p v-if="form.errors.destination_country" class="err">{{ form.errors.destination_country }}</p>
            </div>
            <div class="md:col-span-2">
                <label class="label">Cities Covered</label>
                <input v-model="form.destination_cities" type="text" class="input" placeholder="Makkah, Madinah, Jeddah" />
            </div>
            <div>
                <label class="label">Departure Date <span class="req">*</span></label>
                <input v-model="form.departure_date" name="departure_date" type="date" class="input" />
                <p v-if="form.errors.departure_date" class="err">{{ form.errors.departure_date }}</p>
            </div>
            <div>
                <label class="label">Return Date</label>
                <input v-model="form.return_date" name="return_date" type="date" class="input" />
                <p v-if="form.errors.return_date" class="err">{{ form.errors.return_date }}</p>
            </div>
            <div>
                <label class="label">Duration</label>
                <input :value="`${duration.days}D / ${duration.nights}N`" type="text" class="input bg-gray-100" readonly />
                <p class="hint">Calculated from the travel dates.</p>
            </div>
        </FormSection>

        <!-- Pax -->
        <FormSection title="Travellers" icon="users" :hint="`${payingPax} paying pax (infants not charged)`">
            <div>
                <label class="label">Adults <span class="req">*</span></label>
                <input v-model="form.adults" type="number" min="1" class="input" />
                <p v-if="form.errors.adults" class="err">{{ form.errors.adults }}</p>
            </div>
            <div>
                <label class="label">Children</label>
                <input v-model="form.children" type="number" min="0" class="input" />
            </div>
            <div>
                <label class="label">Infants</label>
                <input v-model="form.infants" type="number" min="0" class="input" />
                <p class="hint">Not counted in the per-pax price.</p>
            </div>
        </FormSection>

        <!-- Traveller list -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2">
                    <font-awesome-icon icon="passport" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Traveller List</h2>
                </div>
                <button type="button" class="add-btn" @click="form.travellers.push({ name: '', passport_number: '', date_of_birth: '', room_type: '' })">
                    <font-awesome-icon icon="plus" class="w-3 h-3" /> Add Traveller
                </button>
            </div>

            <p v-if="! form.travellers.length" class="text-sm text-gray-400">
                Add each traveller's passport details — needed for visa, ticketing and the hotel rooming list.
            </p>

            <div v-for="(traveller, index) in form.travellers" :key="index" class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-3 items-end">
                <div>
                    <label class="label">Name</label>
                    <input v-model="traveller.name" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Passport No <span class="req">*</span></label>
                    <input v-model="traveller.passport_number" type="text" class="input uppercase" />
                </div>
                <div>
                    <label class="label">Date of Birth</label>
                    <input v-model="traveller.date_of_birth" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Room</label>
                    <input v-model="traveller.room_type" type="text" class="input" placeholder="Double / Triple" />
                </div>
                <button type="button" class="remove-btn" @click="form.travellers.splice(index, 1)">
                    <font-awesome-icon icon="trash" class="w-3.5 h-3.5" /> Remove
                </button>
            </div>
        </section>

        <!-- Itinerary -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2">
                    <font-awesome-icon icon="map-location-dot" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Day-by-Day Itinerary</h2>
                </div>
                <button type="button" class="add-btn" @click="addDay">
                    <font-awesome-icon icon="plus" class="w-3 h-3" /> Add Day
                </button>
            </div>

            <p v-if="! form.itinerary.length" class="text-sm text-gray-400">No itinerary yet — add the day plan the customer will receive.</p>

            <div v-for="(day, index) in form.itinerary" :key="index" class="border border-gray-100 rounded-xl p-4 mb-3">
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
                    <div>
                        <label class="label">Day</label>
                        <input v-model="day.day" type="number" min="1" class="input" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="label">Title</label>
                        <input v-model="day.title" type="text" class="input" placeholder="Arrival in Jeddah &amp; transfer to Makkah" />
                    </div>
                    <button type="button" class="remove-btn" @click="form.itinerary.splice(index, 1)">
                        <font-awesome-icon icon="trash" class="w-3.5 h-3.5" /> Remove
                    </button>
                </div>
                <div class="mt-3">
                    <label class="label">Description</label>
                    <textarea v-model="day.description" rows="2" class="input resize-none"></textarea>
                </div>
            </div>
        </section>

        <!-- Inclusions -->
        <FormSection title="Inclusions &amp; Services" icon="concierge-bell">
            <div>
                <label class="label">Hotel Details</label>
                <input v-model="form.hotel_details" type="text" class="input" placeholder="Hilton Makkah (4N) + Anwar Al Madinah (3N)" />
            </div>
            <div>
                <label class="label">Room Type</label>
                <input v-model="form.room_type" type="text" class="input" placeholder="Quad sharing" />
            </div>
            <div>
                <label class="label">Meal Plan</label>
                <select v-model="form.meal_plan" class="input">
                    <option value="">— Select —</option>
                    <option value="RO">Room Only</option>
                    <option value="BB">Bed &amp; Breakfast</option>
                    <option value="HB">Half Board</option>
                    <option value="FB">Full Board</option>
                    <option value="AI">All Inclusive</option>
                </select>
            </div>
            <div>
                <label class="label">Transport Details</label>
                <input v-model="form.transport_details" type="text" class="input" placeholder="AC bus for all transfers &amp; ziyarah" />
            </div>
            <div>
                <label class="label">Tour Guide</label>
                <input v-model="form.tour_guide_name" type="text" class="input" />
            </div>
            <div>
                <label class="label">Guide Phone</label>
                <input v-model="form.tour_guide_phone" type="text" class="input" />
            </div>
            <div class="flex flex-col gap-2 justify-end pb-1">
                <label class="toggle">
                    <input v-model="form.visa_included" type="checkbox" class="checkbox" />
                    <span>Visa included</span>
                </label>
                <label class="toggle">
                    <input v-model="form.air_ticket_included" type="checkbox" class="checkbox" />
                    <span>Air ticket included</span>
                </label>
                <label class="toggle">
                    <input v-model="form.insurance_included" type="checkbox" class="checkbox" />
                    <span>Insurance included</span>
                </label>
            </div>
            <div class="md:col-span-2 lg:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="label">Inclusions</label>
                    <textarea v-model="form.inclusions" rows="4" class="input resize-none" placeholder="One item per line"></textarea>
                </div>
                <div>
                    <label class="label">Exclusions</label>
                    <textarea v-model="form.exclusions" rows="4" class="input resize-none" placeholder="One item per line"></textarea>
                </div>
            </div>
        </FormSection>

        <template #rates>
            <div>
                <label class="label">Cost per Pax (Supplier) <span class="req">*</span></label>
                <input v-model="form.cost_per_pax" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Land + air cost we pay per traveller.</p>
            </div>
            <div>
                <label class="label">Price per Pax (Selling) <span class="req">*</span></label>
                <input v-model="form.price_per_pax" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Package price quoted per traveller.</p>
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
import { serviceDefaults, toDateInput, today, num, repeatable } from '@/Composables/useServiceForm';

const props = defineProps({
    record:       Object,
    clients:      Array,
    agents:       Array,
    nextRef:      String,
    statuses:     Object,
    packageTypes: Object,
});

const form = useForm({
    ...serviceDefaults(props.record, { defaultStatus: 'inquiry' }),

    lead_traveller_name:    props.record?.lead_traveller_name ?? '',
    lead_traveller_phone:   props.record?.lead_traveller_phone ?? '',
    lead_traveller_email:   props.record?.lead_traveller_email ?? '',
    lead_traveller_address: props.record?.lead_traveller_address ?? '',
    passport_number:        props.record?.passport_number ?? '',

    package_name:        props.record?.package_name ?? '',
    package_code:        props.record?.package_code ?? '',
    package_type:        props.record?.package_type ?? 'group_tour',
    destination_country: props.record?.destination_country ?? '',
    destination_cities:  props.record?.destination_cities ?? '',
    departure_date:      toDateInput(props.record?.departure_date) || today(),
    return_date:         toDateInput(props.record?.return_date),

    adults:     props.record?.adults ?? 1,
    children:   props.record?.children ?? 0,
    infants:    props.record?.infants ?? 0,
    travellers: repeatable(props.record, 'travellers', { name: '', passport_number: '', date_of_birth: '', room_type: '' }),
    itinerary:  repeatable(props.record, 'itinerary', { day: 1, title: '', description: '' }),

    inclusions:          props.record?.inclusions ?? '',
    exclusions:          props.record?.exclusions ?? '',
    hotel_details:       props.record?.hotel_details ?? '',
    room_type:           props.record?.room_type ?? '',
    meal_plan:           props.record?.meal_plan ?? '',
    transport_details:   props.record?.transport_details ?? '',
    visa_included:       props.record?.visa_included ?? false,
    air_ticket_included: props.record?.air_ticket_included ?? false,
    insurance_included:  props.record?.insurance_included ?? false,
    tour_guide_name:     props.record?.tour_guide_name ?? '',
    tour_guide_phone:    props.record?.tour_guide_phone ?? '',

    cost_per_pax:  num(props.record?.cost_per_pax),
    price_per_pax: num(props.record?.price_per_pax),
});

/** Mirrors TourPackage::deriveSellingPrice(). */
const duration = computed(() => {
    if (! form.departure_date || ! form.return_date) {
        return { days: 1, nights: 0 };
    }
    const nights = Math.max(0, Math.round((new Date(form.return_date) - new Date(form.departure_date)) / 86400000));
    return { days: nights + 1, nights };
});

const payingPax = computed(() => Math.max(1, (Number(form.adults) || 0) + (Number(form.children) || 0)));
const purchase  = computed(() => num(form.cost_per_pax) * payingPax.value);
const selling   = computed(() => num(form.price_per_pax) * payingPax.value);

const unitHint = computed(() => `${payingPax.value} paying pax × per-pax rate`);

function addDay() {
    form.itinerary.push({ day: form.itinerary.length + 1, title: '', description: '' });
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
.toggle { @apply flex items-center gap-2 text-sm text-gray-700 border border-gray-200 rounded-xl px-3.5 py-2 bg-white cursor-pointer; }
.checkbox { @apply rounded border-gray-300 text-blue-600 focus:ring-blue-500; }
.add-btn { @apply text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-full flex items-center gap-1.5 transition; }
.remove-btn { @apply text-xs font-semibold text-red-600 hover:bg-red-50 px-3 py-2.5 rounded-lg flex items-center gap-1.5 transition w-fit; }
</style>
