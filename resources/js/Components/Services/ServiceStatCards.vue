<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <!-- Hero card -->
        <div class="rounded-[24px] p-6 text-white shadow-md overflow-hidden bg-gradient-to-br" :class="accentGradient">
            <div class="flex justify-between items-start mb-4">
                <h3 class="font-medium text-white/80 text-[15px]">{{ heroLabel }}</h3>
                <div class="w-8 h-8 rounded-full border border-white/25 flex items-center justify-center bg-white/10">
                    <font-awesome-icon :icon="icon" class="w-3 h-3 text-white" />
                </div>
            </div>
            <div class="text-[52px] font-bold mb-5 tracking-tight leading-none">{{ stats.total }}</div>
            <div class="text-xs text-white/75 font-medium">{{ stats.this_month }} added this month</div>
        </div>

        <div class="rounded-[24px] border border-blue-100 bg-gradient-to-br from-blue-50 via-white to-white p-6 shadow-[0_2px_12px_rgba(37,99,235,0.08)]">
            <div class="flex justify-between items-start mb-4">
                <h3 class="font-medium text-blue-900 text-[15px]">Total Value</h3>
                <div class="w-8 h-8 rounded-full border border-blue-200 bg-blue-100/70 flex items-center justify-center">
                    <font-awesome-icon icon="bangladeshi-taka-sign" class="w-3 h-3 text-blue-700" />
                </div>
            </div>
            <div class="amount-text text-[34px] font-bold mb-5 tracking-tight leading-none text-blue-900">{{ money(stats.total_value) }}</div>
            <div class="text-xs text-blue-700/70 font-medium">Billed to customers</div>
        </div>

        <div class="rounded-[24px] border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-white p-6 shadow-[0_2px_12px_rgba(16,185,129,0.08)]">
            <div class="flex justify-between items-start mb-4">
                <h3 class="font-medium text-emerald-900 text-[15px]">Collected</h3>
                <div class="w-8 h-8 rounded-full border border-emerald-200 bg-emerald-100/70 flex items-center justify-center">
                    <font-awesome-icon icon="circle-check" class="w-3 h-3 text-emerald-500" />
                </div>
            </div>
            <div class="amount-text text-[34px] font-bold mb-5 tracking-tight leading-none text-emerald-600">{{ money(stats.collected) }}</div>
            <div class="text-xs text-emerald-700/70 font-medium">Profit <span class="amount-text">{{ money(stats.gross_profit) }}</span></div>
        </div>

        <div class="rounded-[24px] border border-rose-100 bg-gradient-to-br from-rose-50 via-white to-white p-6 shadow-[0_2px_12px_rgba(244,63,94,0.08)]">
            <div class="flex justify-between items-start mb-4">
                <h3 class="font-medium text-rose-900 text-[15px]">Outstanding Due</h3>
                <div class="w-8 h-8 rounded-full border border-rose-200 bg-rose-100/70 flex items-center justify-center">
                    <font-awesome-icon icon="triangle-exclamation" class="w-3 h-3 text-red-500" />
                </div>
            </div>
            <div class="amount-text text-[34px] font-bold mb-5 tracking-tight leading-none text-red-600">{{ money(stats.due) }}</div>
            <div class="text-xs text-rose-700/70 font-medium">Receivable from customers</div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    stats:     { type: Object, required: true },
    heroLabel: { type: String, default: 'Total Records' },
    icon:      { type: String, default: 'list' },
    accent:    { type: String, default: 'blue' },
});

const GRADIENTS = {
    blue:    'from-[#1d4ed8] to-[#1e3a8a]',
    emerald: 'from-emerald-600 to-emerald-800',
    amber:   'from-amber-500 to-orange-700',
    violet:  'from-violet-600 to-indigo-800',
    rose:    'from-rose-500 to-rose-800',
    teal:    'from-teal-600 to-cyan-800',
};

const accentGradient = computed(() => GRADIENTS[props.accent] ?? GRADIENTS.blue);

function money(value) {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Number(value ?? 0));
}
</script>
