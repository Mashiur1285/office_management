<template>
    <ServiceFormShell
        :form="form"
        :record="record"
        route-base="other-services"
        title="Other Services"
        singular="Service"
        :next-ref="nextRef"
        :statuses="statuses"
        :agents="agents"
        :purchase="purchase"
        :selling="selling"
        unit-hint="what we pay out vs what the customer is billed"
    >
        <!-- Service -->
        <FormSection title="Service" icon="screwdriver-wrench">
            <div>
                <label class="label">Category <span class="req">*</span></label>
                <select v-model="form.service_category" class="input">
                    <option v-for="(label, value) in categories" :key="value" :value="value">{{ label }}</option>
                </select>
                <p class="hint">Category decides which extra fields appear below.</p>
            </div>
            <div>
                <label class="label">Service Name <span class="req">*</span></label>
                <input v-model="form.service_name" name="service_name" type="text" class="input" :placeholder="namePlaceholder" />
                <p v-if="form.errors.service_name" class="err">{{ form.errors.service_name }}</p>
            </div>
            <div>
                <label class="label">Number of Persons <span class="req">*</span></label>
                <input v-model="form.no_of_persons" type="number" min="1" class="input" />
                <p v-if="form.errors.no_of_persons" class="err">{{ form.errors.no_of_persons }}</p>
            </div>
            <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Description</label>
                <textarea v-model="form.description" rows="2" class="input resize-none" placeholder="What exactly is being delivered"></textarea>
            </div>
        </FormSection>

        <!-- Customer -->
        <FormSection title="Customer" icon="user">
            <CustomerFields
                :form="form"
                :clients="clients"
                name-label="Customer Name"
                :fields="{ name: 'customer_name', phone: 'customer_phone', email: 'customer_email', passport: 'passport_number', address: 'customer_address' }"
            />

            <div>
                <label class="label">Date of Birth</label>
                <input v-model="form.date_of_birth" type="date" class="input" />
            </div>
        </FormSection>

        <!-- Student counseling -->
        <FormSection v-if="form.service_category === 'student_counseling'" title="Student Counseling" icon="graduation-cap">
            <div>
                <label class="label">Institution Name</label>
                <input v-model="form.institution_name" type="text" class="input" placeholder="University / college" />
            </div>
            <div>
                <label class="label">Course Name</label>
                <input v-model="form.course_name" type="text" class="input" placeholder="BSc in Computer Science" />
            </div>
            <div>
                <label class="label">Study Level</label>
                <select v-model="form.study_level" class="input">
                    <option value="">— Select —</option>
                    <option v-for="(label, value) in studyLevels" :key="value" :value="value">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Intake Session</label>
                <input v-model="form.intake_session" type="text" class="input" placeholder="Fall 2026" />
            </div>
            <div>
                <label class="label">Destination Country</label>
                <input v-model="form.destination_country" type="text" class="input" placeholder="Canada" />
            </div>
            <div>
                <label class="label">IELTS / Test Score</label>
                <input v-model="form.ielts_score" type="text" class="input" placeholder="7.0" />
            </div>
            <div>
                <label class="label">Application ID</label>
                <input v-model="form.application_id" type="text" class="input" />
            </div>
        </FormSection>

        <!-- Manpower -->
        <FormSection v-if="form.service_category === 'manpower'" title="Manpower / Employment" icon="briefcase">
            <div>
                <label class="label">Employer Name</label>
                <input v-model="form.employer_name" type="text" class="input" />
            </div>
            <div>
                <label class="label">Job Title</label>
                <input v-model="form.job_title" type="text" class="input" placeholder="Construction Worker" />
            </div>
            <div>
                <label class="label">Job Sector</label>
                <input v-model="form.job_sector" type="text" class="input" placeholder="Construction / Hospitality" />
            </div>
            <div>
                <label class="label">Destination Country</label>
                <input v-model="form.destination_country" type="text" class="input" placeholder="Saudi Arabia" />
            </div>
            <div>
                <label class="label">Work Permit No</label>
                <input v-model="form.work_permit_no" type="text" class="input" />
            </div>
            <div>
                <label class="label">Demand Letter No</label>
                <input v-model="form.demand_letter_no" type="text" class="input" />
            </div>
            <div>
                <label class="label">Contract Duration (months)</label>
                <input v-model="form.contract_duration_months" type="number" min="1" class="input" placeholder="24" />
            </div>
            <div>
                <label class="label">Monthly Salary</label>
                <input v-model="form.monthly_salary" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
            </div>
        </FormSection>

        <!-- Medical tourism -->
        <FormSection v-if="form.service_category === 'medical_tourism'" title="Medical Tourism" icon="hospital-user">
            <div>
                <label class="label">Hospital Name</label>
                <input v-model="form.hospital_name" type="text" class="input" placeholder="Bumrungrad International" />
            </div>
            <div>
                <label class="label">Treatment Type</label>
                <input v-model="form.treatment_type" type="text" class="input" placeholder="Cardiology / Oncology" />
            </div>
            <div>
                <label class="label">Destination Country</label>
                <input v-model="form.destination_country" type="text" class="input" placeholder="Thailand" />
            </div>
            <div>
                <label class="label">Appointment Date</label>
                <input v-model="form.appointment_date" type="date" class="input" />
            </div>
        </FormSection>

        <!-- Generic destination for the remaining categories -->
        <FormSection v-if="! ['student_counseling', 'manpower', 'medical_tourism'].includes(form.service_category)" title="Reference" icon="circle-info">
            <div>
                <label class="label">Related Country</label>
                <input v-model="form.destination_country" type="text" class="input" placeholder="If applicable" />
            </div>
            <div>
                <label class="label">Reference / Application ID</label>
                <input v-model="form.application_id" type="text" class="input" />
            </div>
        </FormSection>

        <!-- Timeline -->
        <FormSection title="Timeline" icon="calendar-day">
            <div>
                <label class="label">Service Date <span class="req">*</span></label>
                <input v-model="form.service_date" name="service_date" type="date" class="input" />
                <p v-if="form.errors.service_date" class="err">{{ form.errors.service_date }}</p>
            </div>
            <div>
                <label class="label">Expected Completion</label>
                <input v-model="form.expected_completion_date" type="date" class="input" />
            </div>
            <div>
                <label class="label">Completed On</label>
                <input v-model="form.completion_date" type="date" class="input" />
            </div>
        </FormSection>

        <template #rates>
            <div>
                <label class="label">Cost / Payable <span class="req">*</span></label>
                <input v-model="form.purchase_price" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">What we pay to the partner or institution.</p>
            </div>
            <div>
                <label class="label">Selling Price <span class="req">*</span></label>
                <input v-model="form.selling_price" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                <p class="hint">Base price billed to the customer.</p>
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
    record:      Object,
    clients:     Array,
    agents:      Array,
    nextRef:     String,
    statuses:    Object,
    categories:  Object,
    studyLevels: Object,
});

const form = useForm({
    ...serviceDefaults(props.record, { defaultStatus: 'inquiry' }),

    service_category: props.record?.service_category ?? 'student_counseling',
    service_name:     props.record?.service_name ?? '',
    description:      props.record?.description ?? '',

    customer_name:    props.record?.customer_name ?? '',
    customer_phone:   props.record?.customer_phone ?? '',
    customer_email:   props.record?.customer_email ?? '',
    customer_address: props.record?.customer_address ?? '',
    passport_number:  props.record?.passport_number ?? '',
    date_of_birth:    toDateInput(props.record?.date_of_birth),
    no_of_persons:    props.record?.no_of_persons ?? 1,

    institution_name:    props.record?.institution_name ?? '',
    course_name:         props.record?.course_name ?? '',
    study_level:         props.record?.study_level ?? '',
    intake_session:      props.record?.intake_session ?? '',
    destination_country: props.record?.destination_country ?? '',
    ielts_score:         props.record?.ielts_score ?? '',
    application_id:      props.record?.application_id ?? '',

    employer_name:            props.record?.employer_name ?? '',
    job_title:                props.record?.job_title ?? '',
    job_sector:               props.record?.job_sector ?? '',
    work_permit_no:           props.record?.work_permit_no ?? '',
    contract_duration_months: props.record?.contract_duration_months ?? '',
    demand_letter_no:         props.record?.demand_letter_no ?? '',
    monthly_salary:           props.record?.monthly_salary ?? '',

    hospital_name:    props.record?.hospital_name ?? '',
    treatment_type:   props.record?.treatment_type ?? '',
    appointment_date: toDateInput(props.record?.appointment_date),

    service_date:             toDateInput(props.record?.service_date) || today(),
    expected_completion_date: toDateInput(props.record?.expected_completion_date),
    completion_date:          toDateInput(props.record?.completion_date),

    purchase_price: num(props.record?.purchase_price),
    selling_price:  num(props.record?.selling_price),
});

const purchase = computed(() => num(form.purchase_price));
const selling  = computed(() => num(form.selling_price));

const namePlaceholder = computed(() => ({
    student_counseling: 'University admission processing',
    manpower:           'Overseas employment processing',
    medical_tourism:    'Treatment coordination & appointment',
    insurance:          'Travel insurance — 30 days',
    attestation:        'Certificate attestation — MOFA',
    translation:        'Document translation — 5 pages',
    other:              'Service title',
}[form.service_category] ?? 'Service title'));
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
