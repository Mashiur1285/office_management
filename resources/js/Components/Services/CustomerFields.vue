<template>
    <!-- Registered client (optional) -->
    <div>
        <label class="label">Registered Client <span class="text-gray-400 font-normal">(optional)</span></label>
        <select v-model="form.client_id" class="input" @change="fillFromClient">
            <option :value="null">— Walk-in / not registered —</option>
            <option v-for="client in clients" :key="client.id" :value="client.id">
                {{ client.name }}<template v-if="client.mobile"> — {{ client.mobile }}</template>
            </option>
        </select>
        <p class="hint">Linking a client copies their contact details and keeps the booking on their ledger.</p>
        <p v-if="fields.passport" class="hint">Leave it blank and a client is created from the details below. A passport that already exists is linked instead of duplicated.</p>
    </div>

    <div>
        <label class="label">{{ labels.name }} <span class="req">*</span></label>
        <input v-model="form[fields.name]" :name="fields.name" type="text" class="input" placeholder="Full name as per passport" />
        <p v-if="form.errors[fields.name]" class="err">{{ form.errors[fields.name] }}</p>
    </div>

    <div v-if="fields.phone">
        <label class="label">Phone</label>
        <input v-model="form[fields.phone]" type="text" class="input" placeholder="01XXXXXXXXX" />
        <p v-if="form.errors[fields.phone]" class="err">{{ form.errors[fields.phone] }}</p>
    </div>

    <div v-if="fields.email">
        <label class="label">Email</label>
        <input v-model="form[fields.email]" type="email" class="input" placeholder="name@example.com" />
        <p v-if="form.errors[fields.email]" class="err">{{ form.errors[fields.email] }}</p>
    </div>

    <div v-if="fields.passport">
        <label class="label">Passport No <span class="req">*</span></label>
        <input v-model="form[fields.passport]" type="text" class="input uppercase" placeholder="A01234567" />
        <p v-if="form.errors[fields.passport]" class="err">{{ form.errors[fields.passport] }}</p>
    </div>

    <div v-if="fields.address" class="md:col-span-2 lg:col-span-3">
        <label class="label">Address</label>
        <input v-model="form[fields.address]" type="text" class="input" placeholder="Street, city, district" />
        <p v-if="form.errors[fields.address]" class="err">{{ form.errors[fields.address] }}</p>
    </div>

    <slot />
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    form:    { type: Object, required: true },
    clients: { type: Array,  default: () => [] },
    fields:  { type: Object, required: true }, // { name, phone, email, passport, address }
    nameLabel: { type: String, default: 'Full Name' },
});

const labels = computed(() => ({ name: props.nameLabel }));

/**
 * Pre-fill the contact block from the selected client, but never overwrite
 * something the operator already typed.
 */
function fillFromClient() {
    const client = props.clients.find((c) => c.id === props.form.client_id);
    if (! client) return;

    const map = {
        [props.fields.name]:     client.name,
        [props.fields.phone]:    client.mobile,
        [props.fields.email]:    client.email,
        [props.fields.passport]: client.passport_number,
        [props.fields.address]:  client.address,
    };

    Object.entries(map).forEach(([field, value]) => {
        if (field && value && ! props.form[field]) {
            props.form[field] = value;
        }
    });
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
