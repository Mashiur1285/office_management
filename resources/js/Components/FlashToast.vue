<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-3 opacity-0"
        >
            <div
                v-if="toast"
                class="fixed bottom-6 right-6 z-[100] flex max-w-sm items-start gap-3 rounded-2xl px-5 py-4 text-sm shadow-xl ring-1"
                :class="toast.wrapper"
                role="status"
                aria-live="polite"
            >
                <font-awesome-icon :icon="toast.icon" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                <p class="font-semibold leading-snug">{{ toast.message }}</p>
                <button
                    type="button"
                    class="-mr-1 ml-1 flex-shrink-0 rounded-lg p-1 opacity-70 transition hover:opacity-100"
                    aria-label="Dismiss"
                    @click="toast = null"
                >
                    <font-awesome-icon icon="times" class="h-3 w-3" />
                </button>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, watch } from 'vue';

const { duration } = defineProps({
    duration: { type: Number, default: 4000 },
});

const page = usePage();
const toast = ref(null);
let timer = null;

const styles = {
    success: { wrapper: 'bg-emerald-600 text-white ring-emerald-700/20', icon: 'circle-check' },
    error:   { wrapper: 'bg-red-600 text-white ring-red-700/20', icon: 'circle-exclamation' },
    warning: { wrapper: 'bg-amber-500 text-white ring-amber-600/20', icon: 'triangle-exclamation' },
    info:    { wrapper: 'bg-blue-600 text-white ring-blue-700/20', icon: 'circle-info' },
};

/**
 * Watches the flash bag itself rather than the message text: Inertia hands
 * back a fresh props object on every visit, so recording the same payment
 * twice still raises the toast twice.
 */
watch(
    () => page.props.flash,
    (flash) => {
        const type = ['success', 'error', 'warning', 'info'].find((key) => flash?.[key]);

        if (! type) return;

        toast.value = { ...styles[type], message: flash[type] };

        if (timer) clearTimeout(timer);
        timer = setTimeout(() => { toast.value = null; }, duration);
    },
    { immediate: true, deep: true }
);

onBeforeUnmount(() => {
    if (timer) clearTimeout(timer);
});
</script>
