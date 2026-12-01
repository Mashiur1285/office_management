<template>
    <div>
        <label class="label">Referrer Name</label>
        <input v-model="form.referrer_name" type="text" class="input" placeholder="Who brought this customer" />
        <p v-if="form.errors.referrer_name" class="err">{{ form.errors.referrer_name }}</p>
    </div>

    <div>
        <label class="label">Referrer Phone</label>
        <input v-model="form.referrer_phone" type="text" class="input" placeholder="01XXXXXXXXX" />
        <p v-if="form.errors.referrer_phone" class="err">{{ form.errors.referrer_phone }}</p>
    </div>

    <div>
        <label class="label">Referrer Commission</label>
        <input v-model="form.referrer_commission" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
        <p class="hint">Deducted from gross profit.</p>
        <p v-if="form.errors.referrer_commission" class="err">{{ form.errors.referrer_commission }}</p>
    </div>

    <div>
        <label class="label">Commission Status</label>
        <select v-model="form.referrer_commission_status" class="input">
            <option value="pending">Pending</option>
            <option value="disbursed">Disbursed</option>
        </select>
    </div>

    <div>
        <label class="label">Disbursement Method</label>
        <select v-model="form.referrer_disbursement_method" class="input">
            <option value="">— Select —</option>
            <option v-for="method in methods" :key="method" :value="method">{{ method }}</option>
        </select>
    </div>

    <div>
        <label class="label">Paid to Referrer On</label>
        <input v-model="form.referrer_paid_at" type="date" class="input" />
        <p v-if="form.errors.referrer_paid_at" class="err">{{ form.errors.referrer_paid_at }}</p>
    </div>
</template>

<script setup>
defineProps({
    form: { type: Object, required: true },
});

const methods = ['Cash', 'Bank Transfer', 'bKash', 'Nagad', 'Rocket', 'Cheque', 'Adjustment'];
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
