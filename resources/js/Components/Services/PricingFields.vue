<template>
    <div>
        <label class="label">Currency <span class="req">*</span></label>
        <select v-model="form.currency" class="input" @change="onCurrencyChange">
            <option v-for="code in currencies" :key="code" :value="code">{{ code }}</option>
        </select>
        <p v-if="form.errors.currency" class="err">{{ form.errors.currency }}</p>
    </div>

    <div>
        <label class="label">Exchange Rate to BDT <span class="req">*</span></label>
        <input v-model="form.exchange_rate" type="number" step="0.0001" min="0.0001" class="input" :disabled="form.currency === 'BDT'" />
        <p class="hint">1 {{ form.currency }} = {{ form.exchange_rate || 1 }} BDT</p>
        <p v-if="form.errors.exchange_rate" class="err">{{ form.errors.exchange_rate }}</p>
    </div>

    <!-- Module-specific unit rate inputs (cost/night, cost/day, cost/pax, flat cost…) -->
    <slot name="rates" />

    <div>
        <label class="label">Service Charge</label>
        <input v-model="form.service_charge" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
        <p v-if="form.errors.service_charge" class="err">{{ form.errors.service_charge }}</p>
    </div>

    <div>
        <label class="label">Additional Charge</label>
        <input v-model="form.additional_charge" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
        <p v-if="form.errors.additional_charge" class="err">{{ form.errors.additional_charge }}</p>
    </div>

    <div>
        <label class="label">Discount</label>
        <input v-model="form.discount" type="number" step="0.01" min="0" class="input" placeholder="0.00" />
        <p v-if="form.errors.discount" class="err">{{ form.errors.discount }}</p>
    </div>

    <!-- Live summary -->
    <div class="md:col-span-2 lg:col-span-3 mt-1">
        <div class="rounded-2xl border border-gray-200 bg-gray-50/70 p-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <div class="text-xs uppercase tracking-wider text-gray-400 font-semibold mb-1">Purchase (Cost)</div>
                    <div class="amount-text text-lg font-bold">{{ form.currency }} {{ money(purchase) }}</div>
                    <div v-if="unitHint" class="text-xs text-gray-400 mt-0.5">{{ unitHint }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wider text-gray-400 font-semibold mb-1">Selling</div>
                    <div class="amount-text text-lg font-bold">{{ form.currency }} {{ money(selling) }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wider text-gray-400 font-semibold mb-1">Customer Total</div>
                    <div class="amount-text text-lg font-bold">{{ form.currency }} {{ money(total) }}</div>
                    <div v-if="form.currency !== 'BDT'" class="text-xs text-gray-400 mt-0.5">≈ BDT <span class="amount-text">{{ money(totalBdt) }}</span></div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wider text-gray-400 font-semibold mb-1">Gross Profit</div>
                    <div class="amount-text text-lg font-bold">
                        {{ form.currency }} <span class="amount-text">{{ money(profit) }}</span>
                    </div>
                    <div class="text-xs text-gray-400 mt-0.5">after cost &amp; referrer</div>
                </div>
            </div>

            <p class="text-xs text-gray-400 mt-4 leading-relaxed">
                Total = Selling + Service Charge + Additional Charge − Discount.
                Gross Profit = Total − Purchase − Referrer Commission (<span class="amount-text">{{ money(form.referrer_commission || 0) }}</span>).
            </p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    form:     { type: Object, required: true },
    purchase: { type: Number, default: 0 },
    selling:  { type: Number, default: 0 },
    unitHint: { type: String, default: '' },
});

const currencies = ['BDT', 'USD', 'THB', 'INR', 'SAR', 'AED', 'MYR', 'EUR', 'GBP', 'SGD'];

const num = (value) => Number(value ?? 0) || 0;

const total = computed(() =>
    props.selling + num(props.form.service_charge) + num(props.form.additional_charge) - num(props.form.discount)
);

const profit = computed(() => total.value - props.purchase - num(props.form.referrer_commission));

const totalBdt = computed(() => total.value * (num(props.form.exchange_rate) || 1));

function onCurrencyChange() {
    if (props.form.currency === 'BDT') {
        props.form.exchange_rate = 1;
    }
}

function money(value) {
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value ?? 0));
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white disabled:bg-gray-100 disabled:text-gray-500; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
