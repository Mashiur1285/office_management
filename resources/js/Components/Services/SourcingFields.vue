<template>
    <div>
        <label class="label">Contact Type <span class="req">*</span></label>
        <select v-model="form.contact_type" class="input">
            <option value="self">Self (booked directly by us)</option>
            <option value="agent">Agent</option>
            <option value="direct_agent">Direct Agent</option>
        </select>
        <p v-if="form.errors.contact_type" class="err">{{ form.errors.contact_type }}</p>
    </div>

    <div>
        <label class="label">Registered Agent</label>
        <select v-model="form.agent_id" class="input" @change="fillFromAgent">
            <option :value="null">— None —</option>
            <option v-for="agent in agents" :key="agent.id" :value="agent.id">
                {{ agent.name }}<template v-if="agent.mobile"> — {{ agent.mobile }}</template>
            </option>
        </select>
        <p v-if="form.errors.agent_id" class="err">{{ form.errors.agent_id }}</p>
    </div>

    <div>
        <label class="label">Supplier / Vendor Name</label>
        <input v-model="form.supplier_name" type="text" class="input" placeholder="If not a registered agent" />
        <p v-if="form.errors.supplier_name" class="err">{{ form.errors.supplier_name }}</p>
    </div>

    <div>
        <label class="label">Supplier Phone</label>
        <input v-model="form.supplier_phone" type="text" class="input" placeholder="01XXXXXXXXX" />
        <p v-if="form.errors.supplier_phone" class="err">{{ form.errors.supplier_phone }}</p>
    </div>

    <template v-if="showSupplierPayment">
        <div>
            <label class="label">Paid to Supplier?</label>
            <label class="toggle">
                <input v-model="form.paid_to_supplier" type="checkbox" class="checkbox" />
                <span>Supplier has been settled</span>
            </label>
        </div>

        <div>
            <label class="label">Supplier Paid On</label>
            <input v-model="form.supplier_paid_at" type="date" class="input" />
            <p v-if="form.errors.supplier_paid_at" class="err">{{ form.errors.supplier_paid_at }}</p>
        </div>
    </template>
</template>

<script setup>
const props = defineProps({
    form:   { type: Object, required: true },
    agents: { type: Array,  default: () => [] },
    showSupplierPayment: { type: Boolean, default: true },
});

function fillFromAgent() {
    const agent = props.agents.find((a) => a.id === props.form.agent_id);
    if (! agent) return;

    if (! props.form.supplier_name)  props.form.supplier_name = agent.name;
    if (! props.form.supplier_phone) props.form.supplier_phone = agent.mobile ?? '';
    if (props.form.contact_type === 'self') props.form.contact_type = 'agent';
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.toggle { @apply flex items-center gap-2 text-sm text-gray-700 border border-gray-200 rounded-xl px-3.5 py-2.5 bg-white cursor-pointer; }
.checkbox { @apply rounded border-gray-300 text-blue-600 focus:ring-blue-500; }
</style>
