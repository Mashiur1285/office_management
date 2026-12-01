<template>
    <ServiceShowShell
        :record="record"
        route-base="visas"
        title="Visa Processing"
        :heading="record.applicant_name"
        :statuses="statuses"
    >
        <!-- Applicant -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="user" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Applicant</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Name" :value="record.applicant_name" />
                <DetailItem label="Phone" :value="record.applicant_phone" />
                <DetailItem label="Email" :value="record.applicant_email" />
                <DetailItem label="Passport No" :value="record.passport_number" />
                <DetailItem label="Passport Expiry" :value="formatDate(record.passport_expiry)" />
                <DetailItem label="Date of Birth" :value="formatDate(record.date_of_birth)" />
                <DetailItem label="Nationality" :value="record.nationality" />
                <DetailItem label="Total Applicants" :value="record.no_of_applicants" />
                <DetailItem label="Registered Client" :value="record.client?.name" />
                <DetailItem label="Address" :value="record.applicant_address" wide />
            </div>

            <div v-if="record.additional_applicants?.length" class="mt-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">Co-Applicants</p>
                <table class="w-full text-sm border border-gray-100 rounded-xl overflow-hidden">
                    <thead class="bg-gray-50/60">
                        <tr>
                            <th class="th">Name</th>
                            <th class="th">Passport No</th>
                            <th class="th">Date of Birth</th>
                            <th class="th">Client</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(applicant, index) in record.additional_applicants" :key="index">
                            <td class="td">{{ applicant.name || '—' }}</td>
                            <td class="td">{{ applicant.passport_number || '—' }}</td>
                            <td class="td">{{ formatDate(applicant.date_of_birth) }}</td>
                            <td class="td">
                                <Link
                                    v-if="applicant.client_id"
                                    :href="`/clients/${applicant.client_id}`"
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

        <!-- Visa detail -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-5">
                <font-awesome-icon icon="stamp" class="w-3.5 h-3.5 text-gray-400" />
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Visa &amp; Timeline</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-4">
                <DetailItem label="Destination" :value="record.destination_country" />
                <DetailItem label="Visa Type" :value="visaTypes[record.visa_type] ?? record.visa_type" />
                <DetailItem label="Entry Type" :value="titleize(record.entry_type)" />
                <DetailItem label="Duration" :value="record.duration_days ? `${record.duration_days} days` : null" />
                <DetailItem label="Embassy" :value="record.embassy_name" />
                <DetailItem label="Processing Center" :value="record.processing_center" />
                <DetailItem label="Processing Type" :value="titleize(record.processing_type)" />
                <DetailItem label="Application Date" :value="formatDate(record.application_date)" />
                <DetailItem label="Appointment">
                    {{ formatDate(record.appointment_date) }}<template v-if="record.appointment_time"> · {{ record.appointment_time }}</template>
                </DetailItem>
                <DetailItem label="Submitted" :value="formatDate(record.submission_date)" />
                <DetailItem label="Expected Delivery" :value="formatDate(record.expected_delivery_date)" />
                <DetailItem label="Decision Date" :value="formatDate(record.decision_date)" />
                <DetailItem label="Delivered" :value="formatDate(record.delivered_date)" />
                <DetailItem label="Visa Number" :value="record.visa_number" />
                <DetailItem label="Visa Issued" :value="formatDate(record.visa_issue_date)" />
                <DetailItem label="Visa Expires" :value="formatDate(record.visa_expiry_date)" />
                <DetailItem v-if="record.rejection_reason" label="Rejection Reason" :value="record.rejection_reason" wide />
            </div>

            <div v-if="record.required_documents?.length" class="mt-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">Document Checklist</p>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="doc in record.required_documents"
                        :key="doc.name"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold"
                        :class="doc.received ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-gray-100 text-gray-500'"
                    >
                        <font-awesome-icon :icon="doc.received ? 'check' : 'minus'" class="w-2.5 h-2.5" />
                        {{ doc.name }}
                    </span>
                </div>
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
    visaTypes: Object,
});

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
