<template>
    <ServiceShowShell
        :record="record"
        route-base="other-services"
        title="Other Services"
        :heading="record.service_name"
        :statuses="statuses"
    >
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Customer &amp; Service</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Category" :value="categories[record.service_category] ?? record.service_category" />
                <DetailItem label="Service" :value="record.service_name" />
                <DetailItem label="Customer" :value="record.customer_name" />
                <DetailItem label="Phone" :value="record.customer_phone" />
                <DetailItem label="Email" :value="record.customer_email" />
                <DetailItem label="Passport No" :value="record.passport_number" />
                <DetailItem label="Date of Birth" :value="formatDate(record.date_of_birth)" />
                <DetailItem label="Persons" :value="record.no_of_persons" />
                <DetailItem label="Registered Client" :value="record.client?.name" />
                <DetailItem label="Service Date" :value="formatDate(record.service_date)" />
                <DetailItem label="Expected Completion" :value="formatDate(record.expected_completion_date)" />
                <DetailItem label="Completed On" :value="formatDate(record.completion_date)" />
                <DetailItem label="Address" :value="record.customer_address" wide />
                <DetailItem label="Description" :value="record.description" wide />
            </div>
        </section>

        <section v-if="record.service_category === 'student_counseling'" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="graduation-cap" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Student Counseling</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Institution" :value="record.institution_name" />
                <DetailItem label="Course" :value="record.course_name" />
                <DetailItem label="Study Level" :value="studyLevels[record.study_level] ?? record.study_level" />
                <DetailItem label="Intake" :value="record.intake_session" />
                <DetailItem label="Country" :value="record.destination_country" />
                <DetailItem label="IELTS / Test Score" :value="record.ielts_score" />
                <DetailItem label="Application ID" :value="record.application_id" />
            </div>
        </section>

        <section v-if="record.service_category === 'manpower'" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="briefcase" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Manpower / Employment</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Employer" :value="record.employer_name" />
                <DetailItem label="Job Title" :value="record.job_title" />
                <DetailItem label="Job Sector" :value="record.job_sector" />
                <DetailItem label="Country" :value="record.destination_country" />
                <DetailItem label="Work Permit No" :value="record.work_permit_no" />
                <DetailItem label="Demand Letter No" :value="record.demand_letter_no" />
                <DetailItem label="Contract Duration" :value="record.contract_duration_months ? `${record.contract_duration_months} months` : null" />
                <DetailItem label="Monthly Salary" :value="record.monthly_salary ? money(record.monthly_salary) : null" />
            </div>
        </section>

        <section v-if="record.service_category === 'medical_tourism'" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="hospital-user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Medical Tourism</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Hospital" :value="record.hospital_name" />
                <DetailItem label="Treatment" :value="record.treatment_type" />
                <DetailItem label="Country" :value="record.destination_country" />
                <DetailItem label="Appointment" :value="formatDate(record.appointment_date)" />
            </div>
        </section>
    </ServiceShowShell>
</template>

<script setup>
import ServiceShowShell from '@/Components/Services/ServiceShowShell.vue';
import DetailItem from '@/Components/Services/DetailItem.vue';

defineProps({
    record:      Object,
    statuses:    Object,
    categories:  Object,
    studyLevels: Object,
});

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (! value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>
