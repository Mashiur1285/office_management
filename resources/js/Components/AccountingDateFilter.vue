<template>
    <div class="accounting-date-filter flex flex-col gap-2 sm:flex-row sm:items-center">
        <div class="relative min-w-[250px]">
            <VueDatePicker
                v-model="selectedRange"
                range
                :enable-time-picker="false"
                model-type="yyyy-MM-dd"
                :clearable="isAllPeriods"
                :format="pickerFormat"
                :placeholder="isAllPeriods ? 'Select a date range' : 'Select period or range'"
                auto-apply
                :teleport="true"
                @update:model-value="handleUpdate"
            >
                <template #dp-input="{ isMenuOpen }">
                    <button
                        type="button"
                        class="flex min-h-[44px] w-full cursor-pointer items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-2 text-left text-sm font-semibold text-gray-700 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        :aria-label="`Select accounting period or date range: ${displayLabel}`"
                        aria-haspopup="dialog"
                        :aria-expanded="isMenuOpen"
                    >
                        <i class="fa-regular fa-calendar text-[#1d4ed8]"></i>
                        <span class="truncate">{{ displayLabel }}</span>
                    </button>
                </template>
            </VueDatePicker>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <button
                v-for="preset in presets"
                :key="preset.key"
                type="button"
                class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-[11px] font-bold text-gray-600 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-[#1d4ed8]"
                @click="selectPreset(preset.key)"
            >
                {{ preset.label }}
            </button>
            <button
                v-if="isAllPeriods && hasSelection"
                type="button"
                class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-[11px] font-bold text-gray-500 transition hover:bg-gray-50"
                @click="clearSelection"
            >
                All periods
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import VueDatePicker from '@vuepic/vue-datepicker';
import '@vuepic/vue-datepicker/dist/main.css';

const props = defineProps({
    period: {
        type: Object,
        default: null,
    },
    periods: {
        type: Array,
        default: () => [],
    },
    dateRange: {
        type: Object,
        default: () => ({}),
    },
    mode: {
        type: String,
        default: 'period',
    },
});

const isAllPeriods = computed(() => props.mode === 'all' || props.dateRange?.mode === 'all');
const selectedRange = ref(initialRange());
const isNavigating = ref(false);

const presets = computed(() => (isAllPeriods.value
    ? []
    : [
        { key: 'this-month', label: 'This month' },
        { key: 'last-month', label: 'Last month' },
        { key: 'this-quarter', label: 'This quarter' },
        { key: 'this-year', label: 'This year' },
    ]));

const hasSelection = computed(() => Array.isArray(selectedRange.value) && selectedRange.value.length === 2);

const displayLabel = computed(() => {
    if (props.dateRange?.is_custom && props.dateRange?.label) return props.dateRange.label;
    if (props.period?.name) return `${props.period.name} (${props.period.type})`;
    if (props.dateRange?.label) return props.dateRange.label;
    return 'Select a date range';
});

const pickerFormat = (value) => {
    if (!Array.isArray(value) || value.length < 2) return displayLabel.value;
    return `${formatDate(value[0])} – ${formatDate(value[1])}`;
};

watch(
    () => [props.dateRange?.start_date, props.dateRange?.end_date, props.period?.id],
    () => {
        selectedRange.value = initialRange();
    },
);

function initialRange() {
    const start = props.dateRange?.start_date || props.period?.start_date;
    const end = props.dateRange?.end_date || props.period?.end_date;

    return start && end ? [start, end] : null;
}

function formatDate(value) {
    if (!value) return '';
    if (value instanceof Date) {
        return new Intl.DateTimeFormat('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        }).format(value);
    }
    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

function handleUpdate(value) {
    if (isNavigating.value || !Array.isArray(value) || value.length !== 2 || !value[0] || !value[1]) return;

    const [startDate, endDate] = value[0] <= value[1] ? value : [value[1], value[0]];
    const currentStart = props.dateRange?.start_date || props.period?.start_date;
    const currentEnd = props.dateRange?.end_date || props.period?.end_date;

    if (!isAllPeriods.value && startDate === currentStart && endDate === currentEnd) return;
    if (isAllPeriods.value && startDate === currentStart && endDate === currentEnd) return;

    isNavigating.value = true;
    router.get(window.location.pathname, {
        start_date: startDate,
        end_date: endDate,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isNavigating.value = false;
        },
    });
}

function selectPreset(key) {
    const today = new Date();
    let start;
    let end;

    if (key === 'last-month') {
        start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        end = new Date(today.getFullYear(), today.getMonth(), 0);
    } else if (key === 'this-quarter') {
        const quarterStartMonth = Math.floor(today.getMonth() / 3) * 3;
        start = new Date(today.getFullYear(), quarterStartMonth, 1);
        end = new Date(today.getFullYear(), quarterStartMonth + 3, 0);
    } else if (key === 'this-year') {
        start = new Date(today.getFullYear(), 0, 1);
        end = new Date(today.getFullYear(), 11, 31);
    } else {
        start = new Date(today.getFullYear(), today.getMonth(), 1);
        end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
    }

    selectedRange.value = [toDateString(start), toDateString(end)];
    handleUpdate(selectedRange.value);
}

function clearSelection() {
    selectedRange.value = null;
    router.get(window.location.pathname, {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function toDateString(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>

<style>
.accounting-date-filter .dp__input {
    border: 0;
    min-height: 44px;
    padding: 0;
    background: transparent;
}

.accounting-date-filter .dp__input_wrap {
    min-width: 250px;
}

.accounting-date-filter .dp__input_icon,
.accounting-date-filter .dp__clear_icon {
    display: none;
}
</style>
