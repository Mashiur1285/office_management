<template>
    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-2 mb-5">
            <font-awesome-icon v-if="icon" :icon="icon" class="w-3.5 h-3.5 text-gray-400" />
            <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">{{ title }}</h2>
            <span v-if="hint" class="text-xs text-gray-400 font-normal normal-case tracking-normal">— {{ hint }}</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-4">
            <slot />
        </div>
    </section>
</template>

<script setup>
defineProps({
    title: { type: String, required: true },
    icon:  { type: String, default: '' },
    hint:  { type: String, default: '' },
});
</script>
