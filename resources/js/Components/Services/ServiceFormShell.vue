<template>
    <Head :title="pageTitle" />

    <div class="px-4 py-8 md:px-6 lg:px-8 bg-[#f5f6f8] min-h-screen text-gray-800 font-sans">

        <!-- Header -->
        <div class="mb-8">
            <Link :href="`/${routeBase}`" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-2 mb-3">
                <font-awesome-icon icon="arrow-left" class="w-3 h-3" /> Back to {{ title }}
            </Link>
            <h1 class="text-[30px] font-bold text-gray-900 tracking-tight leading-none">{{ pageTitle }}</h1>
            <p class="text-sm text-gray-500 mt-2">
                Reference <span class="font-mono font-semibold text-gray-700">{{ nextRef }}</span>
                <template v-if="! isEdit"> — assigned automatically on save.</template>
            </p>
        </div>

        <div v-if="form.hasErrors" class="mb-6 flex items-start gap-3 rounded-[16px] border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <font-awesome-icon icon="triangle-exclamation" class="w-5 h-5 mt-0.5" />
            <div>
                <p class="font-semibold">Please fix the highlighted fields.</p>
                <p class="text-xs mt-1 text-red-600">{{ firstError }}</p>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <!-- Module-specific sections -->
            <slot />

            <FormSection title="Sourcing" icon="handshake" hint="who we bought this from">
                <SourcingFields :form="form" :agents="agents" :show-supplier-payment="showSupplierPayment" />
            </FormSection>

            <FormSection title="Referral" icon="users" hint="commission payable on this booking">
                <ReferralFields :form="form" />
            </FormSection>

            <FormSection title="Status &amp; Notes" icon="list-check">
                <div>
                    <label class="label">Status <span class="req">*</span></label>
                    <select v-model="form.status" class="input">
                        <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <p v-if="form.errors.status" class="err">{{ form.errors.status }}</p>
                </div>

                <div>
                    <label class="label">Refund Amount</label>
                    <input v-model="form.refund_amount" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
                    <p class="hint">Recorded refunds from the ledger also land here.</p>
                </div>

                <div>
                    <label class="label">Refund Status</label>
                    <select v-model="form.refund_status" class="input">
                        <option value="">— None —</option>
                        <option value="pending">Pending</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="label">Notes / Remarks</label>
                    <textarea v-model="form.notes" rows="3" class="input resize-none" placeholder="Internal remarks, special instructions, follow-up reminders…"></textarea>
                </div>

                <AttachmentsField :form="form" :uploaded="record?.attachments ?? []" />
            </FormSection>

            <!-- Submit -->
            <div class="flex items-center justify-end gap-3 pb-4">
                <Link :href="`/${routeBase}`" class="px-5 py-2.5 rounded-full text-sm font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition bg-white">Cancel</Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-[#1d4ed8] text-white px-6 py-2.5 rounded-full text-sm font-semibold hover:bg-[#1e40af] transition disabled:opacity-60 flex items-center gap-2"
                >
                    <font-awesome-icon v-if="form.processing" icon="spinner" class="w-3.5 h-3.5 animate-spin" />
                    {{ isEdit ? 'Update' : 'Create' }} {{ singular }}
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, nextTick } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import FormSection from './FormSection.vue';
import SourcingFields from './SourcingFields.vue';
import ReferralFields from './ReferralFields.vue';
import AttachmentsField from './AttachmentsField.vue';

const props = defineProps({
    form:      { type: Object, required: true },
    record:    { type: Object, default: null },
    routeBase: { type: String, required: true },
    title:     { type: String, required: true },   // plural, e.g. "Visa Processing"
    singular:  { type: String, required: true },   // e.g. "Application"
    nextRef:   { type: String, default: '' },
    statuses:  { type: Object, default: () => ({}) },
    agents:    { type: Array,  default: () => [] },
    purchase:  { type: Number, default: 0 },
    selling:   { type: Number, default: 0 },
    unitHint:  { type: String, default: '' },
    showSupplierPayment: { type: Boolean, default: true },
});

const isEdit = computed(() => !! props.record);

const pageTitle = computed(() => `${isEdit.value ? 'Edit' : 'New'} ${props.singular}`);

const firstError = computed(() => Object.values(props.form.errors)[0] ?? '');

function focusFirstError(errors) {
    const field = Object.keys(errors || {})[0];
    if (! field) return;

    nextTick(() => {
        const name = field.replace(/\.\d+.*$/, '');
        const el = document.getElementById(name) || document.querySelector(`[name="${name}"]`);
        if (! el) return;
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof el.focus === 'function') el.focus({ preventScroll: true });
    });
}

function submit() {
    const options = { forceFormData: true, onError: focusFirstError };

    if (isEdit.value) {
        props.form
            .transform((data) => ({ ...data, _method: 'put' }))
            .post(`/${props.routeBase}/${props.record.id}`, options);
    } else {
        props.form.post(`/${props.routeBase}`, options);
    }
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
