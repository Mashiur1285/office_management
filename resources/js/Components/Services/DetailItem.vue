<template>
    <div :class="wide ? 'md:col-span-2 lg:col-span-3' : ''">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">{{ label }}</div>
        <div :class="['text-sm font-medium text-gray-800 break-words', { 'email-value': label.toLowerCase() === 'email' }]">
            <slot>{{ display }}</slot>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number, Boolean, null], default: null },
    wide:  { type: Boolean, default: false },
});

const display = computed(() => {
    if (props.value === null || props.value === undefined || props.value === '') return '—';
    if (typeof props.value === 'boolean') return props.value ? 'Yes' : 'No';
    return props.value;
});
</script>
