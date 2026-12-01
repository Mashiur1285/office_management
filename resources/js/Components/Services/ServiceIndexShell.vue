<template>
    <Head :title="title" />

    <div class="px-4 py-8 md:px-6 lg:px-8 bg-[#f5f6f8] min-h-screen text-gray-800 font-sans">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="text-[32px] font-bold text-gray-900 tracking-tight leading-none mb-2">{{ title }}</h1>
                <p class="text-sm text-gray-500">{{ subtitle }}</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a :href="`/${routeBase}/export/print${exportQuery}`" target="_blank" class="pill">
                    <font-awesome-icon icon="print" class="w-3.5 h-3.5" /> Print
                </a>
                <a :href="`/${routeBase}/export/pdf${exportQuery}`" class="pill text-red-600 hover:bg-red-50">
                    <font-awesome-icon icon="file-pdf" class="w-3.5 h-3.5" /> PDF
                </a>
                <a :href="`/${routeBase}/export/excel${exportQuery}`" class="pill text-emerald-600 hover:bg-emerald-50">
                    <font-awesome-icon icon="file-excel" class="w-3.5 h-3.5" /> Excel
                </a>
                <Link :href="`/${routeBase}/create`" class="bg-[#1d4ed8] text-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-[#1e40af] transition flex items-center gap-2 shadow-sm">
                    <font-awesome-icon icon="plus" class="w-3.5 h-3.5" /> {{ createLabel }}
                </Link>
            </div>
        </div>

        <ServiceStatCards :stats="stats" :hero-label="heroLabel" :icon="icon" :accent="accent" />

        <div v-if="flash.success" class="mb-6 flex items-center gap-3 rounded-[16px] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm">
            <font-awesome-icon icon="check-circle" class="w-5 h-5" />
            <span>{{ flash.success }}</span>
        </div>

        <ServiceFilterBar
            :filters="filters"
            :statuses="statuses"
            :placeholder="searchPlaceholder"
            :extra-keys="extraKeys"
            @change="applyFilters"
        >
            <template #default="slotProps">
                <slot name="filters" v-bind="slotProps" />
            </template>
        </ServiceFilterBar>

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/60">
                            <th v-for="column in columns" :key="column" class="text-left px-5 py-3.5 font-semibold text-gray-500 text-xs uppercase tracking-wider whitespace-nowrap">
                                {{ column }}
                            </th>
                            <th class="text-right px-5 py-3.5 font-semibold text-gray-500 text-xs uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-if="records.data.length === 0">
                            <td :colspan="columns.length + 1" class="px-5 py-16 text-center text-gray-400">
                                <font-awesome-icon :icon="icon" class="w-8 h-8 mb-3 block mx-auto opacity-30" />
                                {{ emptyText }}
                            </td>
                        </tr>
                        <tr v-for="record in records.data" :key="record.id" class="hover:bg-gray-50/50 transition-colors align-top">
                            <slot name="row" :record="record" />
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="`/${routeBase}/${record.id}`" title="View" class="action-btn text-blue-700 hover:bg-blue-50">
                                        <font-awesome-icon icon="eye" class="w-4 h-4" />
                                    </Link>
                                    <Link :href="`/${routeBase}/${record.id}/edit`" title="Edit" class="action-btn text-gray-600 hover:bg-gray-100">
                                        <font-awesome-icon icon="pen-to-square" class="w-4 h-4" />
                                    </Link>
                                    <button type="button" title="Delete" class="action-btn text-red-500 hover:bg-red-50" @click="confirmDelete(record)">
                                        <font-awesome-icon icon="trash" class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="records.last_page > 1" class="px-5 py-4 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
                <span>Showing {{ records.from }} – {{ records.to }} of {{ records.total }}</span>
                <div class="flex gap-2">
                    <Link v-if="records.prev_page_url" :href="records.prev_page_url" class="px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 font-medium transition">Prev</Link>
                    <Link v-if="records.next_page_url" :href="records.next_page_url" class="px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 font-medium transition">Next</Link>
                </div>
            </div>
        </div>

        <!-- Delete confirmation -->
        <div v-if="pendingDelete" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" @click.self="pendingDelete = null">
            <div class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-xl">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Delete this record?</h3>
                <p class="text-sm text-gray-500 mb-5">
                    <strong>{{ pendingDelete.booking_ref }}</strong> and all of its payment entries will be permanently removed.
                </p>
                <div class="flex gap-3">
                    <button class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium" @click="pendingDelete = null">Cancel</button>
                    <button class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium" @click="destroy">Delete</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import ServiceStatCards from './ServiceStatCards.vue';
import ServiceFilterBar from './ServiceFilterBar.vue';

const props = defineProps({
    title:             { type: String, required: true },
    subtitle:          { type: String, default: '' },
    createLabel:       { type: String, default: 'New' },
    heroLabel:         { type: String, default: 'Total Records' },
    icon:              { type: String, default: 'list' },
    accent:            { type: String, default: 'blue' },
    routeBase:         { type: String, required: true },
    records:           { type: Object, required: true },
    stats:             { type: Object, required: true },
    filters:           { type: Object, default: () => ({}) },
    statuses:          { type: Object, default: () => ({}) },
    columns:           { type: Array,  required: true },
    extraKeys:         { type: Array,  default: () => [] },
    searchPlaceholder: { type: String, default: 'Search…' },
    emptyText:         { type: String, default: 'No records found.' },
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});

const activeFilters = ref({ ...props.filters });
const pendingDelete = ref(null);

const exportQuery = computed(() => {
    const params = new URLSearchParams();
    Object.entries(activeFilters.value).forEach(([key, value]) => {
        if (value) params.set(key, value);
    });
    const qs = params.toString();
    return qs ? `?${qs}` : '';
});

function applyFilters(values) {
    activeFilters.value = values;
    router.get(`/${props.routeBase}`, values, { preserveState: true, replace: true });
}

function confirmDelete(record) {
    pendingDelete.value = record;
}

function destroy() {
    const record = pendingDelete.value;
    pendingDelete.value = null;
    router.delete(`/${props.routeBase}/${record.id}`, { preserveScroll: true });
}
</script>

<style scoped>
.pill { @apply bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-full text-sm font-semibold hover:bg-gray-50 transition flex items-center gap-2 shadow-sm w-fit; }
.action-btn { @apply w-8 h-8 flex items-center justify-center rounded-lg transition; }
</style>
