<template>
    <Head title="Invoices" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Invoices</h1>
                <p class="text-sm text-gray-500 mt-1">Create and track client invoices.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search invoices..."
                        class="w-full rounded-full border border-gray-200 bg-gray-50 py-2.5 pl-10 pr-4 text-sm text-gray-900 transition-colors focus:border-[#1d4ed8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1d4ed8]/20"
                    />
                    <svg
                        class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                        />
                    </svg>
                </div>
                <!-- Export Excel -->
                <a
                    :href="route('invoices.export', { type: 'excel', search: searchQuery })"
                    class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors whitespace-nowrap"
                >
                    <font-awesome-icon icon="file-excel" class="text-blue-600" />
                    Excel
                </a>
                <!-- Export PDF -->
                <a
                    :href="route('invoices.export', { type: 'pdf', search: searchQuery })"
                    class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors whitespace-nowrap"
                >
                    <font-awesome-icon icon="file-pdf" class="text-red-500" />
                    PDF
                </a>
                <Link
                    v-if="canAdd"
                    :href="route('invoices.create')"
                    class="bg-[#1d4ed8] hover:bg-[#154130] text-white px-4 py-2 rounded-full text-sm font-medium transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap"
                >
                    <font-awesome-icon icon="plus" />
                    New Invoice
                </Link>
            </div>
        </div>

        <!-- Data Table -->
        <div class="rounded-2xl border border-gray-100 bg-white shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Invoice No</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Service</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Due</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="invoice in invoices" :key="invoice.id" class="hover:bg-gray-50" @click="closeActionMenu">
                            <td class="px-4 py-3 font-semibold text-gray-900 whitespace-nowrap">{{ invoice.invoice_no }}</td>
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ invoice.invoice_date }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ invoice.client_name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ formatService(invoice.service_category, invoice.service_type) }}</td>
                            <td class="px-4 py-3 text-right text-gray-900">
                                <span class="amount-text">{{ money(invoice.total_amount) }}</span>
                            </td>
                            <td class="amount-text px-4 py-3 text-right text-blue-700">{{ money(invoice.paid_amount) }}</td>
                            <td class="amount-text px-4 py-3 text-right text-orange-700">{{ money(invoice.due_amount) }}</td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex flex-wrap items-center justify-center gap-1.5">
                                    <!-- A fully credited invoice owes nothing, so "Unpaid" beside
                                         "Refunded" would only confuse; the refund badge says it all. -->
                                    <span
                                        v-if="refundStatus(invoice) !== 'Refunded'"
                                        :class="statusClass(invoice.payment_status)"
                                        class="px-2 py-1 text-xs font-semibold rounded-full capitalize"
                                    >
                                        {{ invoice.payment_status }}
                                    </span>
                                    <span
                                        v-if="refundStatus(invoice)"
                                        :class="refundStatus(invoice) === 'Refunded' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'"
                                        class="px-2 py-1 text-xs font-semibold rounded-full"
                                    >
                                        {{ refundStatus(invoice) }}
                                    </span>
                                </div>
                            </td>
                        <td class="px-4 py-3 text-right" @click.stop>
                            <div class="flex items-center justify-end gap-2">
                                <IconButton
                                    v-if="canEdit"
                                    icon="fa-solid fa-pen-to-square"
                                    class="bg-blue-50 text-blue-600 hover:bg-blue-100"
                                    tooltip="Edit invoice"
                                    @click="router.visit(route('invoices.edit', invoice.id))"
                                />
                                <IconButton
                                    icon="fa-solid fa-eye"
                                    class="bg-gray-100 text-gray-600 hover:bg-gray-200"
                                    tooltip="View invoice"
                                    @click="router.visit(route('invoices.show', invoice.id))"
                                />
                                <div class="relative">
                                    <button
                                        type="button"
                                        data-invoice-action-trigger
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition duration-200 hover:bg-gray-200"
                                        title="More invoice actions"
                                        aria-label="More invoice actions"
                                        @click="toggleActionMenu(invoice.id, $event)"
                                    >
                                        <span aria-hidden="true" class="text-lg leading-none">⋮</span>
                                    </button>
                                </div>
                            </div>
                        </td>
                        </tr>
                        <tr v-if="invoices.length === 0">
                            <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500">
                                No invoices found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="actionMenuId && selectedInvoice"
                :style="actionMenuStyle"
                data-invoice-action-menu
                class="fixed z-[100] min-w-48 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 text-left shadow-xl"
                role="menu"
                @click.stop
            >
                <Link
                    v-if="canEdit && canRefund(selectedInvoice)"
                    :href="route('invoices.refund', selectedInvoice.id)"
                    class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    @click="closeActionMenu"
                >
                    <font-awesome-icon icon="hand-holding-dollar" class="w-3.5 text-rose-600" />
                    Refund
                </Link>
                <a
                    :href="route('invoices.receipt', selectedInvoice.id)"
                    target="_blank"
                    class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    @click="closeActionMenu"
                >
                    <font-awesome-icon icon="receipt" class="w-3.5 text-emerald-600" />
                    Money receipt
                </a>
                <a
                    :href="route('invoices.download', selectedInvoice.id)"
                    class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    @click="closeActionMenu"
                >
                    <font-awesome-icon icon="download" class="w-3.5 text-gray-600" />
                    Download PDF
                </a>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import IconButton from '@/Components/Buttons/IconButton.vue';

const props = defineProps({
    invoices: Array,
    filters: Object,
});

const page = usePage();
const canAdd = computed(() => {
    const perms = page.props.userPermissions || [];
    return perms.includes('invoice.add') || perms.includes('invoice.*') || perms.includes('*') || perms.includes('superadmin');
});

const canEdit = computed(() => {
    const perms = page.props.userPermissions || [];
    return perms.includes('invoice.update') || perms.includes('invoice.*') || perms.includes('*') || perms.includes('superadmin');
});


const searchQuery = ref(props.filters?.search || '');
const actionMenuId = ref(null);
const actionMenuStyle = ref({});

const selectedInvoice = computed(() => {
    return (props.invoices || []).find((invoice) => String(invoice.id) === String(actionMenuId.value)) || null;
});

const canRefund = (invoice) => {
    if (!invoice) return false;

    return Number(invoice.total_amount || 0) > Number(invoice.credited_amount || 0);
};

const toggleActionMenu = (invoiceId, event) => {
    if (actionMenuId.value === invoiceId) {
        closeActionMenu();
        return;
    }

    const trigger = event?.currentTarget;
    const invoice = (props.invoices || []).find((item) => String(item.id) === String(invoiceId));

    if (trigger) {
        const rect = trigger.getBoundingClientRect();
        const menuHeight = canRefund(invoice) ? 136 : 96;
        const viewportPadding = 8;
        const opensUp = rect.bottom + menuHeight + viewportPadding > window.innerHeight;

        actionMenuStyle.value = {
            position: 'fixed',
            right: `${Math.max(viewportPadding, window.innerWidth - rect.right)}px`,
            ...(opensUp
                ? { bottom: `${Math.max(viewportPadding, window.innerHeight - rect.top + viewportPadding)}px` }
                : { top: `${rect.bottom + viewportPadding}px` }),
        };
    }

    actionMenuId.value = invoiceId;
};

const closeActionMenu = () => {
    actionMenuId.value = null;
    actionMenuStyle.value = {};
};

const handleActionMenuOutsidePointer = (event) => {
    if (!(event.target instanceof Element)) return;

    if (
        event.target.closest('[data-invoice-action-trigger]')
        || event.target.closest('[data-invoice-action-menu]')
    ) {
        return;
    }

    closeActionMenu();
};

onMounted(() => {
    document.addEventListener('pointerdown', handleActionMenuOutsidePointer);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleActionMenuOutsidePointer);
});

// Debounce search to avoid too many requests
let searchTimeout = null;
watch(searchQuery, (value) => {
    if (searchTimeout) clearTimeout(searchTimeout);
    
    searchTimeout = setTimeout(() => {
        router.get(
            route('invoices.index'),
            { search: value || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    }, 300);
});


const money = (value) => {
    if (value === null || value === undefined) return '0.00';
    return new Intl.NumberFormat('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
};

const statusClass = (status) => {
    if (status === 'paid') return 'bg-blue-100 text-blue-800';
    if (status === 'partial') return 'bg-yellow-100 text-yellow-800';
    return 'bg-orange-100 text-orange-800';
};

const refundStatus = (invoice) => {
    const credited = Number(invoice.credited_amount || 0);
    const total = Number(invoice.total_amount || 0);

    if (credited <= 0) return null;

    return credited >= total ? 'Refunded' : 'Partial Refund';
};

const formatService = (category, type) => {
    const map = {
        travel_tourism: 'Travel & Tourism',
        manpower_exporting: 'Manpower Exporting',
        student_package: 'Student Package',
        other_income: 'Other Income',
    };
    const categoryLabel = map[category] || category;
    return type ? `${categoryLabel} • ${type}` : categoryLabel;
};
</script>
