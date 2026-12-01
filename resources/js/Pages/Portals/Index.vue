<template>
    <Head title="Portal Management" />

    <div class="min-h-screen bg-[#f5f6f8] px-4 py-8 font-sans text-gray-800 md:px-6 lg:px-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">Portal</p>
                <h1 class="text-[32px] font-bold leading-none tracking-tight text-gray-900">Agent Portal Management</h1>
                <p class="mt-2 text-sm text-gray-500">Create and manage login access for your agents.</p>
            </div>
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50 px-5 py-3 text-right">
                <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Total Agents</p>
                <p class="text-2xl font-bold text-indigo-900">{{ totalAgents }}</p>
            </div>
        </div>

        <div class="mb-5 rounded-[24px] border border-gray-100 bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.02)]">
            <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="searchAgents">
                <div class="flex flex-1 items-center gap-2 rounded-full border border-gray-100 bg-gray-50/80 px-4 py-2.5 text-gray-400">
                    <font-awesome-icon icon="magnifying-glass" class="h-4 w-4" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        class="w-full border-none bg-transparent text-sm text-gray-700 outline-none focus:ring-0"
                        placeholder="Search agent name, mobile, or email..."
                    />
                    <button v-if="searchQuery" type="button" class="text-gray-400 hover:text-gray-700" @click="clearSearch">
                        <font-awesome-icon icon="xmark" class="h-4 w-4" />
                    </button>
                </div>
                <button type="submit" class="rounded-full bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e40af]">
                    Search
                </button>
            </form>
        </div>

        <div class="overflow-hidden rounded-[24px] border border-gray-100 bg-white shadow-[0_2px_12px_rgba(0,0,0,0.02)]">
            <div class="border-b border-gray-100 px-6 py-5">
                <h2 class="text-lg font-bold text-gray-900">Agent Portals</h2>
                <p class="mt-1 text-sm text-gray-500">Portal accounts are created and maintained from this page.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <tr>
                            <th class="px-6 py-4">Agent</th>
                            <th class="px-6 py-4">Services</th>
                            <th class="px-6 py-4 text-center">Clients</th>
                            <th class="px-6 py-4">Portal Status</th>
                            <th class="px-6 py-4">Login Email</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="agent in agentRows" :key="agent.id" class="transition-colors hover:bg-gray-50/60">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900">{{ agent.name }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ agent.mobile || 'No mobile number' }}<span v-if="agent.district"> · {{ agent.district }}</span></p>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex max-w-[230px] flex-wrap gap-1.5">
                                    <span v-for="service in agent.services || []" :key="service" class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">
                                        {{ service }}
                                    </span>
                                    <span v-if="!agent.services?.length" class="text-xs text-gray-400">—</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ agent.clients_count }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span v-if="agent.has_account" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                    <font-awesome-icon icon="circle-check" class="h-3 w-3" /> Active
                                </span>
                                <span v-else class="inline-flex items-center gap-1.5 rounded-full border border-amber-100 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">
                                    <font-awesome-icon icon="clock" class="h-3 w-3" /> Not Created
                                </span>
                            </td>
                            <td class="email-value px-6 py-4 text-gray-600">{{ agent.account_email || '—' }}</td>
                            <td class="px-6 py-4 text-right">
                                <button
                                    v-if="!agent.has_account"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-4 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100"
                                    @click="openCreate(agent)"
                                >
                                    <font-awesome-icon icon="plus" class="h-3 w-3" /> Create Portal
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-4 py-2 text-xs font-bold text-amber-700 transition hover:bg-amber-100"
                                    @click="openReset(agent)"
                                >
                                    <font-awesome-icon icon="key" class="h-3 w-3" /> Reset Password
                                </button>
                            </td>
                        </tr>
                        <tr v-if="agentRows.length === 0">
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-300">
                                    <font-awesome-icon icon="user-shield" class="h-6 w-6" />
                                </div>
                                <p class="font-semibold text-gray-700">No agents found</p>
                                <p class="mt-1 text-sm text-gray-400">Add an agent first, then create their portal here.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="paginationLinks.length > 3" class="flex flex-wrap items-center justify-center gap-1 border-t border-gray-100 px-5 py-4">
                <Link
                    v-for="(link, index) in paginationLinks"
                    :key="index"
                    :href="link.url || '#'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    :class="link.url ? (link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100') : 'cursor-default text-gray-300'"
                    v-html="link.label"
                />
            </div>
        </div>
    </div>

    <div v-if="modal.open" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/40 p-4" @click.self="closeModal">
        <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
            <div class="mb-5 flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Portal Management</p>
                    <h2 class="mt-1 text-xl font-bold text-gray-900">{{ modal.type === 'create' ? 'Create Agent Portal' : 'Reset Portal Password' }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ modal.agent?.name }}</p>
                </div>
                <button type="button" class="text-gray-400 hover:text-gray-700" @click="closeModal">
                    <font-awesome-icon icon="xmark" class="h-5 w-5" />
                </button>
            </div>

            <form class="space-y-4" @submit.prevent="submitModal">
                <div v-if="modal.type === 'create'">
                    <label class="mb-1.5 block text-sm font-semibold text-gray-700">Login Email</label>
                    <input v-model="createForm.email" type="email" required placeholder="agent@example.com" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" />
                    <p v-if="createForm.errors.email" class="mt-1 text-xs text-red-600">{{ createForm.errors.email }}</p>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-700">{{ modal.type === 'create' ? 'Initial Password' : 'New Password' }}</label>
                    <div class="relative">
                        <input v-model="activeForm.password" :type="showPassword ? 'text' : 'password'" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password" class="w-full rounded-xl border border-gray-200 px-4 py-3 pr-12 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 transition-colors hover:text-gray-700"
                            :title="showPassword ? 'Hide password' : 'Show password'"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            @click="showPassword = !showPassword"
                        >
                            <font-awesome-icon :icon="showPassword ? 'eye-slash' : 'eye'" class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="activeForm.errors.password" class="mt-1 text-xs text-red-600">{{ activeForm.errors.password }}</p>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50" @click="closeModal">Cancel</button>
                    <button type="submit" :disabled="activeForm.processing" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                        {{ activeForm.processing ? 'Saving...' : (modal.type === 'create' ? 'Create Portal' : 'Update Password') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    agents: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const agentRows = computed(() => props.agents?.data || []);
const totalAgents = computed(() => props.agents?.total ?? agentRows.value.length);
const paginationLinks = computed(() => props.agents?.links || []);
const searchQuery = ref(props.filters?.search || '');

const searchAgents = () => {
    router.get(route('portals.index'), { search: searchQuery.value || undefined }, { preserveState: true, preserveScroll: true });
};

const clearSearch = () => {
    searchQuery.value = '';
    searchAgents();
};

const modal = ref({ open: false, type: null, agent: null });
const showPassword = ref(false);
const createForm = useForm({ email: '', password: '' });
const resetForm = useForm({ password: '' });
const activeForm = computed(() => modal.value.type === 'create' ? createForm : resetForm);

const openCreate = (agent) => {
    showPassword.value = false;
    createForm.reset();
    createForm.clearErrors();
    modal.value = { open: true, type: 'create', agent };
};

const openReset = (agent) => {
    showPassword.value = false;
    resetForm.reset();
    resetForm.clearErrors();
    modal.value = { open: true, type: 'reset', agent };
};

const closeModal = () => {
    showPassword.value = false;
    modal.value = { open: false, type: null, agent: null };
};

const submitModal = () => {
    const agentId = modal.value.agent?.id;
    if (!agentId) return;

    const form = activeForm.value;
    const endpoint = modal.value.type === 'create' ? 'agents.create-account' : 'agents.reset-password';

    form.post(route(endpoint, agentId), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
};
</script>
