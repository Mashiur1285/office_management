<template>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6 flex flex-col lg:flex-row gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <font-awesome-icon icon="magnifying-glass" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
            <input
                v-model="local.search"
                type="text"
                :placeholder="placeholder"
                class="w-full pl-9 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                @input="emitDebounced"
            />
        </div>

        <select v-model="local.status" class="filter-select" @change="emitNow">
            <option value="">All Statuses</option>
            <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
        </select>

        <slot :local="local" :apply="emitNow" />

        <input v-model="local.from" type="date" class="filter-select" title="From date" @change="emitNow" />
        <input v-model="local.to" type="date" class="filter-select" title="To date" @change="emitNow" />

        <button
            v-if="hasActiveFilter"
            type="button"
            class="px-4 py-2.5 text-sm font-semibold text-gray-600 border border-gray-200 rounded-xl hover:bg-gray-50 transition whitespace-nowrap"
            @click="reset"
        >
            Clear
        </button>
    </div>
</template>

<script setup>
import { computed, reactive } from 'vue';

const props = defineProps({
    filters:     { type: Object, default: () => ({}) },
    statuses:    { type: Object, default: () => ({}) },
    placeholder: { type: String, default: 'Search…' },
    extraKeys:   { type: Array,  default: () => [] },
});

const emit = defineEmits(['change']);

const local = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    from:   props.filters.from ?? '',
    to:     props.filters.to ?? '',
    ...Object.fromEntries(props.extraKeys.map((key) => [key, props.filters[key] ?? ''])),
});

const hasActiveFilter = computed(() => Object.values(local).some((value) => value !== '' && value !== null));

let timer = null;

function emitDebounced() {
    clearTimeout(timer);
    timer = setTimeout(emitNow, 300);
}

function emitNow() {
    clearTimeout(timer);
    emit('change', { ...local });
}

function reset() {
    Object.keys(local).forEach((key) => { local[key] = ''; });
    emitNow();
}
</script>

<style scoped>
.filter-select { @apply text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700; }
</style>
