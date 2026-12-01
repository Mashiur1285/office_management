<template>
    <button
        type="button"
        class="role-status-toggle"
        :class="formData.is_active ? 'role-status-toggle--active' : 'role-status-toggle--inactive'"
        :aria-label="formData.is_active ? 'Deactivate role' : 'Activate role'"
        :title="formData.is_active ? 'Active — click to deactivate' : 'Inactive — click to activate'"
        :disabled="formData.processing"
        @click="updateStatus"
    >
        <span class="role-status-toggle__track">
            <span class="role-status-toggle__thumb">
                {{ formData.is_active ? '✓' : '×' }}
            </span>
        </span>
    </button>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    data: { type: Object, required: true },
});

const formData = useForm({
    is_active: Boolean(props.data.is_active),
});

const updateStatus = () => {
    const nextValue = !formData.is_active;
    formData.is_active = nextValue;

    formData.put(route('roles.update', { role: props.data.id }), {
        preserveScroll: true,
        onError: () => {
            formData.is_active = !nextValue;
        },
    });
};
</script>

<style scoped>
.role-status-toggle {
    display: inline-flex;
    width: 44px;
    height: 26px;
    padding: 0;
    border: 0;
    border-radius: 9999px;
    background: transparent;
    cursor: pointer;
    transition: opacity 0.15s ease;
}

.role-status-toggle:disabled {
    cursor: wait;
    opacity: 0.6;
}

.role-status-toggle__track {
    position: relative;
    display: block;
    width: 44px;
    height: 26px;
    border-radius: 9999px;
    background: #cbd5e1;
    transition: background-color 0.2s ease;
}

.role-status-toggle--active .role-status-toggle__track {
    background: #2563eb;
}

.role-status-toggle__thumb {
    position: absolute;
    top: 3px;
    left: 3px;
    display: flex;
    width: 20px;
    height: 20px;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    background: white;
    color: #64748b;
    font-size: 12px;
    font-weight: 800;
    line-height: 1;
    box-shadow: 0 1px 3px rgb(15 23 42 / 0.25);
    transition: transform 0.2s ease, color 0.2s ease;
}

.role-status-toggle--active .role-status-toggle__thumb {
    color: #2563eb;
    transform: translateX(18px);
}
</style>
