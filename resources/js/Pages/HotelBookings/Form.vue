<template>
    <ServiceFormShell
        :form="form"
        :record="record"
        route-base="hotel-bookings"
        title="Hotel Bookings"
        singular="Booking"
        :next-ref="nextRef"
        :statuses="statuses"
        :agents="agents"
        :purchase="purchase"
        :selling="selling"
        :unit-hint="unitHint"
    >
        <!-- Guest -->
        <FormSection title="Guest" icon="user">
            <CustomerFields
                :form="form"
                :clients="clients"
                name-label="Lead Guest Name"
                :fields="{ name: 'guest_name', phone: 'guest_phone', email: 'guest_email', passport: 'passport_number' }"
            />

            <div>
                <label class="label">Adults <span class="req">*</span></label>
                <input v-model="form.adults" type="number" min="1" class="input" />
                <p v-if="form.errors.adults" class="err">{{ form.errors.adults }}</p>
            </div>

            <div>
                <label class="label">Children</label>
                <input v-model="form.children" type="number" min="0" class="input" />
            </div>
        </FormSection>

        <!-- Additional guests -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2">
                    <font-awesome-icon icon="users" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Rooming List</h2>
                </div>
                <button type="button" class="add-btn" @click="form.additional_guests.push({ name: '', passport_number: '' })">
                    <font-awesome-icon icon="plus" class="w-3 h-3" /> Add Guest
                </button>
            </div>

            <p v-if="! form.additional_guests.length" class="text-sm text-gray-400">
                Only the lead guest so far. Add the other names the hotel needs on the rooming list.
            </p>

            <div v-for="(guest, index) in form.additional_guests" :key="index" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3 items-end">
                <div>
                    <label class="label">Name</label>
                    <input v-model="guest.name" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Passport No <span class="req">*</span></label>
                    <input v-model="guest.passport_number" type="text" class="input uppercase" />
                </div>
                <button type="button" class="remove-btn" @click="form.additional_guests.splice(index, 1)">
                    <font-awesome-icon icon="trash" class="w-3.5 h-3.5" /> Remove
                </button>
            </div>
        </section>

        <!-- Hotel -->
        <FormSection title="Hotel" icon="hotel">
            <div>
                <label class="label">Hotel Name <span class="req">*</span></label>
                <input v-model="form.hotel_name" name="hotel_name" type="text" class="input" placeholder="Ambassador Bangkok" />
                <p v-if="form.errors.hotel_name" class="err">{{ form.errors.hotel_name }}</p>
            </div>
            <div>
                <label class="label">City</label>
                <input v-model="form.city" type="text" class="input" placeholder="Bangkok" />
            </div>
            <div>
                <label class="label">Country</label>
                <input v-model="form.country" type="text" class="input" placeholder="Thailand" />
            </div>
            <div>
                <label class="label">Star Rating</label>
                <select v-model="form.star_rating" class="input">
                    <option :value="null">— Not set —</option>
                    <option v-for="star in [1,2,3,4,5,6,7]" :key="star" :value="star">{{ star }} Star</option>
                </select>
            </div>
            <div>
                <label class="label">Confirmation No</label>
                <input v-model="form.confirmation_no" type="text" class="input" placeholder="Hotel / OTA reference" />
            </div>
            <div>
                <label class="label">Booking Source <span class="req">*</span></label>
                <select v-model="form.booking_source" class="input">
                    <option value="direct">Direct with hotel</option>
                    <option value="agent">Through agent</option>
                    <option value="ota">OTA (Booking.com, Agoda…)</option>
                    <option value="corporate">Corporate contract</option>
                </select>
            </div>
            <div>
                <label class="label">Booking Type <span class="req">*</span></label>
                <select v-model="form.booking_type" class="input">
                    <option value="tourism">Tourism</option>
                    <option value="medical">Medical</option>
                    <option value="umrah">Umrah</option>
                    <option value="hajj">Hajj</option>
                    <option value="corporate">Corporate</option>
                    <option value="student">Student</option>
                </select>
            </div>
            <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Hotel Address</label>
                <input v-model="form.hotel_address" type="text" class="input" />
            </div>
        </FormSection>

        <!-- Stay -->
        <FormSection title="Stay Details" icon="bed" :hint="`${nights} night(s) × ${form.no_of_rooms || 1} room(s)`">
            <div>
                <label class="label">Check-In <span class="req">*</span></label>
                <input v-model="form.check_in" name="check_in" type="date" class="input" />
                <p v-if="form.errors.check_in" class="err">{{ form.errors.check_in }}</p>
            </div>
            <div>
                <label class="label">Check-Out <span class="req">*</span></label>
                <input v-model="form.check_out" name="check_out" type="date" class="input" />
                <p v-if="form.errors.check_out" class="err">{{ form.errors.check_out }}</p>
            </div>
            <div>
                <label class="label">Nights</label>
                <input :value="nights" type="number" class="input bg-gray-100" readonly />
                <p class="hint">Calculated from the stay dates.</p>
            </div>
            <div>
                <label class="label">Room Type</label>
                <select v-model="form.room_type" class="input">
                    <option value="">— Select —</option>
                    <option v-for="(label, value) in roomTypes" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Number of Rooms <span class="req">*</span></label>
                <input v-model="form.no_of_rooms" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_rooms" class="err">{{ form.errors.no_of_rooms }}</p>
            </div>
            <div>
                <label class="label">Meal Plan <span class="req">*</span></label>
                <select v-model="form.meal_plan" class="input">
                    <option v-for="(label, value) in mealPlans" :key="value" :value="value">{{ value }} — {{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Free Cancellation Until</label>
                <input v-model="form.free_cancellation_until" type="date" class="input" />
            </div>
            <div class="md:col-span-2">
                <label class="label">Special Request</label>
                <input v-model="form.special_request" type="text" class="input" placeholder="High floor, connecting rooms, late check-in…" />
            </div>
            <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Cancellation Policy</label>
                <textarea v-model="form.cancellation_policy" rows="2" class="input resize-none" placeholder="e.g. Free cancellation until 3 days before arrival, then 1 night charge."></textarea>
            </div>
        </FormSection>

        <template #rates>
            <div>
                <label class="label">Cost per Night (Agent Net) <span class="req">*</span></label>
                <input v-model="form.cost_per_night" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Per room, per night — what we pay.</p>
            </div>
            <div>
                <label class="label">Rate per Night (Selling) <span class="req">*</span></label>
                <input v-model="form.rate_per_night" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Per room, per night — what we charge.</p>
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
    record:    Object,
    clients:   Array,
    agents:    Array,
    nextRef:   String,
    statuses:  Object,
    mealPlans: Object,
    roomTypes: Object,
});

const form = useForm({
    ...serviceDefaults(props.record, { defaultStatus: 'pending' }),

    guest_name:       props.record?.guest_name ?? '',
    guest_phone:      props.record?.guest_phone ?? '',
    guest_email:      props.record?.guest_email ?? '',
    passport_number:  props.record?.passport_number ?? '',
    adults:           props.record?.adults ?? 1,
    children:         props.record?.children ?? 0,
    additional_guests: repeatable(props.record, 'additional_guests', { name: '', passport_number: '' }),

    hotel_name:      props.record?.hotel_name ?? '',
    hotel_address:   props.record?.hotel_address ?? '',
    city:            props.record?.city ?? '',
    country:         props.record?.country ?? '',
    star_rating:     props.record?.star_rating ?? null,
    confirmation_no: props.record?.confirmation_no ?? '',
    booking_source:  props.record?.booking_source ?? 'agent',
    booking_type:    props.record?.booking_type ?? 'tourism',

    check_in:        toDateInput(props.record?.check_in) || today(),
    check_out:       toDateInput(props.record?.check_out),
    room_type:       props.record?.room_type ?? '',
    no_of_rooms:     props.record?.no_of_rooms ?? 1,
    meal_plan:       props.record?.meal_plan ?? 'RO',
    special_request: props.record?.special_request ?? '',

    free_cancellation_until: toDateInput(props.record?.free_cancellation_until),
    cancellation_policy:     props.record?.cancellation_policy ?? '',

    cost_per_night: num(props.record?.cost_per_night),
    rate_per_night: num(props.record?.rate_per_night),
});

/** Mirrors HotelBooking::deriveSellingPrice() so the preview matches what is saved. */
const nights = computed(() => {
    if (! form.check_in || ! form.check_out) return 1;
    const diff = (new Date(form.check_out) - new Date(form.check_in)) / 86400000;
    return Math.max(1, Math.round(diff) || 1);
});

const units    = computed(() => nights.value * Math.max(1, Number(form.no_of_rooms) || 1));
const purchase = computed(() => num(form.cost_per_night) * units.value);
const selling  = computed(() => num(form.rate_per_night) * units.value);

const unitHint = computed(() => `${nights.value} night(s) × ${Math.max(1, Number(form.no_of_rooms) || 1)} room(s) = ${units.value} room-night(s)`);
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
.add-btn { @apply text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-full flex items-center gap-1.5 transition; }
.remove-btn { @apply text-xs font-semibold text-red-600 hover:bg-red-50 px-3 py-2.5 rounded-lg flex items-center gap-1.5 transition w-fit; }
</style>
