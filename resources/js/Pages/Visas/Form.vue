<template>
    <ServiceFormShell
        :form="form"
        :record="record"
        route-base="visas"
        title="Visa Processing"
        singular="Application"
        :next-ref="nextRef"
        :statuses="statuses"
        :agents="agents"
        :purchase="purchase"
        :selling="selling"
        :show-supplier-payment="false"
        unit-hint="embassy / agent cost vs what the customer pays"
    >
        <!-- Applicant -->
        <FormSection title="Applicant" icon="user">
            <CustomerFields
                :form="form"
                :clients="clients"
                name-label="Applicant Name"
                :fields="{ name: 'applicant_name', phone: 'applicant_phone', email: 'applicant_email', passport: 'passport_number', address: 'applicant_address' }"
            />

            <div>
                <label class="label">Date of Birth</label>
                <input v-model="form.date_of_birth" type="date" class="input" />
            </div>

            <div>
                <label class="label">Passport Expiry</label>
                <input v-model="form.passport_expiry" type="date" class="input" />
                <p v-if="passportExpiringSoon" class="text-xs text-amber-600 mt-1">
                    <font-awesome-icon icon="triangle-exclamation" class="w-3 h-3" />
                    Expires within 6 months — most embassies will reject this.
                </p>
            </div>

            <div>
                <label class="label">Nationality</label>
                <input v-model="form.nationality" type="text" class="input" placeholder="Bangladeshi" />
            </div>

            <div>
                <label class="label">Number of Applicants <span class="req">*</span></label>
                <input v-model="form.no_of_applicants" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_applicants" class="err">{{ form.errors.no_of_applicants }}</p>
            </div>
        </FormSection>

        <!-- Co-applicants -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2">
                    <font-awesome-icon icon="users" class="w-3.5 h-3.5 text-gray-400" />
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Co-Applicants</h2>
                </div>
                <button type="button" class="add-btn" @click="addApplicant">
                    <font-awesome-icon icon="plus" class="w-3 h-3" /> Add
                </button>
            </div>

            <p v-if="! form.additional_applicants.length" class="text-sm text-gray-400">
                Only the main applicant so far. Add family members travelling on the same file.
            </p>

            <div v-for="(applicant, index) in form.additional_applicants" :key="index" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-3 items-end">
                <div>
                    <label class="label">Name</label>
                    <input v-model="applicant.name" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Passport No <span class="req">*</span></label>
                    <input v-model="applicant.passport_number" type="text" class="input uppercase" />
                </div>
                <div>
                    <label class="label">Date of Birth</label>
                    <input v-model="applicant.date_of_birth" type="date" class="input" />
                </div>
                <button type="button" class="remove-btn" @click="form.additional_applicants.splice(index, 1)">
                    <font-awesome-icon icon="trash" class="w-3.5 h-3.5" /> Remove
                </button>
            </div>
        </section>

        <!-- Visa detail -->
        <FormSection title="Visa Details" icon="stamp">
            <div>
                <label class="label">Destination Country <span class="req">*</span></label>
                <input v-model="form.destination_country" name="destination_country" type="text" class="input" placeholder="Thailand" list="visa-countries" />
                <datalist id="visa-countries">
                    <option v-for="country in COUNTRIES" :key="country" :value="country" />
                </datalist>
                <p v-if="form.errors.destination_country" class="err">{{ form.errors.destination_country }}</p>
            </div>

            <div>
                <label class="label">Visa Type <span class="req">*</span></label>
                <select v-model="form.visa_type" class="input">
                    <option v-for="(label, value) in visaTypes" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>

            <div>
                <label class="label">Entry Type <span class="req">*</span></label>
                <select v-model="form.entry_type" class="input">
                    <option value="single">Single Entry</option>
                    <option value="double">Double Entry</option>
                    <option value="multiple">Multiple Entry</option>
                </select>
            </div>

            <div>
                <label class="label">Duration (days)</label>
                <input v-model="form.duration_days" type="number" min="0" class="input" placeholder="30" />
            </div>

            <div>
                <label class="label">Embassy / High Commission</label>
                <input v-model="form.embassy_name" type="text" class="input" placeholder="Royal Thai Embassy, Dhaka" />
            </div>

            <div>
                <label class="label">Processing Center</label>
                <input v-model="form.processing_center" type="text" class="input" placeholder="VFS Global / BLS" />
            </div>

            <div>
                <label class="label">Processing Type <span class="req">*</span></label>
                <select v-model="form.processing_type" class="input">
                    <option value="normal">Normal</option>
                    <option value="express">Express</option>
                    <option value="super_express">Super Express</option>
                </select>
            </div>
        </FormSection>

        <!-- Timeline -->
        <FormSection title="Timeline" icon="calendar-day">
            <div>
                <label class="label">Application Date <span class="req">*</span></label>
                <input v-model="form.application_date" name="application_date" type="date" class="input" />
                <p v-if="form.errors.application_date" class="err">{{ form.errors.application_date }}</p>
            </div>
            <div>
                <label class="label">Appointment Date</label>
                <input v-model="form.appointment_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Appointment Time</label>
                <input v-model="form.appointment_time" type="time" class="input" />
            </div>
            <div>
                <label class="label">Submission Date</label>
                <input v-model="form.submission_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Expected Delivery</label>
                <input v-model="form.expected_delivery_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Decision Date</label>
                <input v-model="form.decision_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Delivered to Client</label>
                <input v-model="form.delivered_date" type="date" class="input" />
            </div>
        </FormSection>

        <!-- Outcome -->
        <FormSection title="Outcome" icon="file-circle-check" hint="fill in once the embassy decides">
            <div>
                <label class="label">Visa Number</label>
                <input v-model="form.visa_number" type="text" class="input uppercase" />
            </div>
            <div>
                <label class="label">Visa Issue Date</label>
                <input v-model="form.visa_issue_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Visa Expiry Date</label>
                <input v-model="form.visa_expiry_date" name="visa_expiry_date" type="date" class="input" />
                <p v-if="form.errors.visa_expiry_date" class="err">{{ form.errors.visa_expiry_date }}</p>
            </div>
            <div v-if="form.status === 'rejected'" class="md:col-span-2 lg:col-span-3">
                <label class="label">Rejection Reason</label>
                <textarea v-model="form.rejection_reason" rows="2" class="input resize-none" placeholder="What the embassy said"></textarea>
            </div>

            <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Document Checklist</label>
                <div class="flex flex-wrap gap-2">
                    <label
                        v-for="doc in form.required_documents"
                        :key="doc.name"
                        class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium cursor-pointer transition"
                        :class="doc.received ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-white text-gray-600'"
                    >
                        <input v-model="doc.received" type="checkbox" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" />
                        {{ doc.name }}
                    </label>
                </div>
                <p class="hint">Tick each document as it is collected from the applicant.</p>
            </div>
        </FormSection>

        <!-- Rate inputs injected into the Pricing section -->
        <template #rates>
            <div>
                <label class="label">Embassy / Agent Cost <span class="req">*</span></label>
                <input v-model="form.purchase_price" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">What we pay out for this visa.</p>
            </div>
            <div>
                <label class="label">Selling Price <span class="req">*</span></label>
                <input v-model="form.selling_price" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Base price quoted to the customer.</p>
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
    visaTypes: Object,
});

const COUNTRIES = [
    'Thailand', 'India', 'Malaysia', 'Singapore', 'Indonesia', 'Vietnam', 'Nepal', 'Sri Lanka',
    'China', 'Japan', 'South Korea', 'Saudi Arabia', 'UAE', 'Qatar', 'Oman', 'Turkey',
    'United Kingdom', 'USA', 'Canada', 'Australia', 'Germany', 'France', 'Italy', 'Schengen',
];

const DEFAULT_DOCUMENTS = [
    'Passport', 'Photograph', 'NID / Birth Certificate', 'Bank Statement', 'Bank Solvency',
    'Trade Licence', 'Employment Letter', 'Air Ticket Booking', 'Hotel Booking', 'Invitation Letter',
];

const form = useForm({
    ...serviceDefaults(props.record, { defaultStatus: 'inquiry', supplierPayment: false }),

    applicant_name:    props.record?.applicant_name ?? '',
    applicant_phone:   props.record?.applicant_phone ?? '',
    applicant_email:   props.record?.applicant_email ?? '',
    applicant_address: props.record?.applicant_address ?? '',
    passport_number:   props.record?.passport_number ?? '',
    passport_expiry:   toDateInput(props.record?.passport_expiry),
    date_of_birth:     toDateInput(props.record?.date_of_birth),
    nationality:       props.record?.nationality ?? 'Bangladeshi',
    no_of_applicants:  props.record?.no_of_applicants ?? 1,
    additional_applicants: repeatable(props.record, 'additional_applicants', { name: '', passport_number: '', date_of_birth: '' }),

    destination_country: props.record?.destination_country ?? '',
    visa_type:           props.record?.visa_type ?? 'tourist',
    entry_type:          props.record?.entry_type ?? 'single',
    duration_days:       props.record?.duration_days ?? '',
    embassy_name:        props.record?.embassy_name ?? '',
    processing_center:   props.record?.processing_center ?? '',
    processing_type:     props.record?.processing_type ?? 'normal',

    application_date:       toDateInput(props.record?.application_date) || today(),
    appointment_date:       toDateInput(props.record?.appointment_date),
    appointment_time:       props.record?.appointment_time ?? '',
    submission_date:        toDateInput(props.record?.submission_date),
    expected_delivery_date: toDateInput(props.record?.expected_delivery_date),
    decision_date:          toDateInput(props.record?.decision_date),
    delivered_date:         toDateInput(props.record?.delivered_date),

    visa_number:      props.record?.visa_number ?? '',
    visa_issue_date:  toDateInput(props.record?.visa_issue_date),
    visa_expiry_date: toDateInput(props.record?.visa_expiry_date),
    rejection_reason: props.record?.rejection_reason ?? '',
    required_documents: props.record?.required_documents?.length
        ? props.record.required_documents
        : DEFAULT_DOCUMENTS.map((name) => ({ name, received: false })),

    purchase_price: num(props.record?.purchase_price),
    selling_price:  num(props.record?.selling_price),
});

const purchase = computed(() => num(form.purchase_price));
const selling  = computed(() => num(form.selling_price));

const passportExpiringSoon = computed(() => {
    if (! form.passport_expiry) return false;
    const sixMonths = new Date();
    sixMonths.setMonth(sixMonths.getMonth() + 6);
    return new Date(form.passport_expiry) < sixMonths;
});

function addApplicant() {
    form.additional_applicants.push({ name: '', passport_number: '', date_of_birth: '' });
}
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
