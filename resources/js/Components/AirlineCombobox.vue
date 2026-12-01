<template>
    <div class="relative" ref="wrapper">
        <input
            ref="inputRef"
            type="text"
            :value="query"
            @input="onInput"
            @focus="open"
            @keydown.escape="close"
            @keydown.down.prevent="moveDown"
            @keydown.up.prevent="moveUp"
            @keydown.enter.prevent="selectHighlighted"
            :placeholder="placeholder"
            class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white"
            autocomplete="off"
        />

        <div
            v-if="isOpen"
            class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden"
        >
            <div class="max-h-60 overflow-y-auto">
                <template v-if="filtered.length">
                    <div
                        v-for="(airline, idx) in filtered"
                        :key="airline.id"
                        @mousedown.prevent="selectAirline(airline)"
                        :class="[
                            'flex items-center gap-3 px-3.5 py-2.5 cursor-pointer text-sm transition',
                            idx === highlighted ? 'bg-blue-50 text-blue-700' : 'hover:bg-gray-50 text-gray-700',
                        ]"
                    >
                        <span class="flex-1 truncate">{{ airline.name }}</span>
                        <button
                            type="button"
                            @mousedown.stop.prevent="editAirline(airline)"
                            class="text-gray-300 hover:text-blue-500 transition ml-1"
                            title="Edit"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            @mousedown.stop.prevent="deleteAirline(airline)"
                            class="text-gray-300 hover:text-red-500 transition"
                            title="Delete"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </template>
                <div v-else class="px-3.5 py-2.5 text-sm text-gray-400">No results found.</div>
            </div>

            <div class="border-t border-gray-100">
                <button
                    type="button"
                    @mousedown.prevent="openAddModal"
                    class="w-full flex items-center gap-2 px-3.5 py-2.5 text-sm text-blue-600 hover:bg-blue-50 font-medium transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add new airline
                </button>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4" @mousedown.self="closeModal">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 z-10">
                <h3 class="text-base font-bold text-gray-800 mb-4">{{ editingAirline ? 'Edit Airline' : 'Add Airline' }}</h3>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Airline Name</label>
                    <input
                        v-model="modalForm.name"
                        type="text"
                        maxlength="255"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="e.g. Biman Bangladesh Airlines"
                    />
                    <p v-if="modalError.name" class="text-xs text-red-500 mt-1">{{ modalError.name }}</p>
                </div>
                <p v-if="modalError.general" class="text-xs text-red-500 mt-2">{{ modalError.general }}</p>
                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="closeModal" class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="button" @click="saveModal" :disabled="saving" class="px-4 py-2 text-sm rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition disabled:opacity-60">
                        {{ saving ? 'Saving...' : 'Save' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Search airline...' },
});

const emit = defineEmits(['update:modelValue']);

const wrapper = ref(null);
const inputRef = ref(null);
const isOpen = ref(false);
const query = ref(props.modelValue || '');
const airlines = ref([]);
const highlighted = ref(0);
const showModal = ref(false);
const editingAirline = ref(null);
const saving = ref(false);
const modalForm = ref({ name: '' });
const modalError = ref({});

const filtered = computed(() => {
    const search = query.value.toLowerCase().trim();

    if (!search) return airlines.value.slice(0, 20);

    return airlines.value
        .filter((airline) => airline.name.toLowerCase().includes(search))
        .slice(0, 20);
});

async function fetchAirlines() {
    const response = await axios.get('/airlines');
    airlines.value = response.data;
}

function onInput(event) {
    query.value = event.target.value;
    highlighted.value = 0;
    isOpen.value = true;
    emit('update:modelValue', query.value);
}

function open() {
    isOpen.value = true;
    query.value = props.modelValue || '';
}

function close() {
    isOpen.value = false;
}

function selectAirline(airline) {
    query.value = airline.name;
    emit('update:modelValue', airline.name);
    isOpen.value = false;
}

function moveDown() {
    if (highlighted.value < filtered.value.length - 1) highlighted.value++;
}

function moveUp() {
    if (highlighted.value > 0) highlighted.value--;
}

function selectHighlighted() {
    if (filtered.value[highlighted.value]) selectAirline(filtered.value[highlighted.value]);
}

function openAddModal() {
    editingAirline.value = null;
    modalForm.value = { name: query.value || '' };
    modalError.value = {};
    showModal.value = true;
    isOpen.value = false;
}

function editAirline(airline) {
    editingAirline.value = airline;
    modalForm.value = { name: airline.name };
    modalError.value = {};
    showModal.value = true;
    isOpen.value = false;
}

async function deleteAirline(airline) {
    if (!confirm(`Delete "${airline.name}"?`)) return;

    await axios.delete(`/airlines/${airline.id}`);
    airlines.value = airlines.value.filter((item) => item.id !== airline.id);
}

function closeModal() {
    showModal.value = false;
}

async function saveModal() {
    modalError.value = {};
    const name = modalForm.value.name.trim();

    if (!name) {
        modalError.value.name = 'Airline name is required';
        return;
    }

    saving.value = true;

    try {
        if (editingAirline.value) {
            const response = await axios.put(`/airlines/${editingAirline.value.id}`, { name });
            const index = airlines.value.findIndex((item) => item.id === editingAirline.value.id);

            if (index !== -1) airlines.value[index] = response.data;
            if (props.modelValue === editingAirline.value.name) emit('update:modelValue', name);
            query.value = name;
        } else {
            const response = await axios.post('/airlines', { name });
            airlines.value.push(response.data);
            selectAirline(response.data);
        }

        showModal.value = false;
    } catch (error) {
        const errors = error.response?.data?.errors || {};
        modalError.value = {
            name: errors.name?.[0],
            general: error.response?.data?.message,
        };
    } finally {
        saving.value = false;
    }
}

function onClickOutside(event) {
    if (wrapper.value && !wrapper.value.contains(event.target)) close();
}

onMounted(() => {
    fetchAirlines();
    document.addEventListener('mousedown', onClickOutside);
});

onUnmounted(() => document.removeEventListener('mousedown', onClickOutside));

watch(() => props.modelValue, (value) => {
    if (value !== query.value) query.value = value || '';
});
</script>
