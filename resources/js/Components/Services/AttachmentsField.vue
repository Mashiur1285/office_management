<template>
    <div class="md:col-span-2 lg:col-span-3">
        <label class="label">Attachments <span class="text-gray-400 font-normal">(optional)</span></label>
        <div class="flex items-center gap-2">
            <input
                ref="fileInput"
                type="file"
                multiple
                accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                class="input min-w-0 flex-1 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                @change="onSelect"
            />
            <button
                v-if="form.attachments.length"
                type="button"
                class="shrink-0 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                @click="cancelSelection"
            >
                Cancel
            </button>
        </div>
        <p class="hint">Passport scans, vouchers, invoices, confirmation slips. Max 10MB per file.</p>
        <p v-if="error" class="err">{{ error }}</p>

        <div v-if="existing.length" class="mt-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Already uploaded</p>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="file in existing"
                    :key="file.path"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-700"
                >
                    <a :href="file.url" target="_blank" class="hover:underline">{{ file.name }}</a>
                    <button type="button" class="text-blue-400 hover:text-red-500" title="Remove" @click="remove(file.path)">
                        <font-awesome-icon icon="xmark" class="w-3 h-3" />
                    </button>
                </span>
            </div>
        </div>

        <div v-if="form.attachments.length" class="mt-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Ready to upload</p>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="file in form.attachments"
                    :key="file.name + file.size"
                    class="inline-flex items-center rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-semibold text-gray-700"
                >
                    {{ file.name }}
                </span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    form:     { type: Object, required: true },
    uploaded: { type: Array,  default: () => [] },
});

const removed = ref([]);
const fileInput = ref(null);

const existing = computed(() => props.uploaded.filter((file) => ! removed.value.includes(file.path)));

const error = computed(() => props.form.errors.attachments || props.form.errors['attachments.0'] || '');

function onSelect(event) {
    props.form.attachments = Array.from(event.target.files ?? []);
}

function cancelSelection() {
    props.form.attachments = [];
    props.form.clearErrors('attachments');
    if (fileInput.value) fileInput.value.value = '';
}

function remove(path) {
    removed.value.push(path);
    props.form.removed_attachments = [...removed.value];
}
</script>

<style scoped>
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white; }
.err   { @apply text-xs text-red-500 mt-1; }
.hint  { @apply text-xs text-gray-400 mt-1; }
</style>
