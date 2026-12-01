<template>
    <Head title="Client Payments" />

    <div class="min-h-screen bg-[#f5f6f8] px-4 py-8 md:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-[32px] font-bold tracking-tight text-gray-900">Client Payments</h1>
                    <p class="text-sm text-gray-500">One place for every service, ticket, payment, and outstanding due.</p>
                </div>
                <Link
                    href="/accounting"
                    class="inline-flex w-fit items-center gap-2 rounded-full border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    <font-awesome-icon icon="arrow-left" class="h-3.5 w-3.5" />
                    Back to Accounts
                </Link>
            </div>

            <FlashToast />

            <div
                v-if="flash.success"
                class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm"
            >
                <font-awesome-icon icon="circle-check" class="h-5 w-5" />
                <span>{{ flash.success }}</span>
            </div>

            <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Select Client</h2>
                        <p class="text-sm text-gray-500">Search by name, passport, or phone.</p>
                    </div>
                    <div class="flex w-full items-center gap-2 lg:max-w-xl">
                        <div class="relative flex-1" ref="clientDropdownRef">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                                <font-awesome-icon icon="magnifying-glass" class="h-4 w-4 text-gray-400" />
                            </div>
                            <input
                                v-model="search"
                                @focus="showClientDropdown = true"
                                type="text"
                                placeholder="Search client by name / passport / phone..."
                                class="w-full rounded-xl border border-gray-300 py-2.5 pl-11 pr-4 text-sm transition-shadow focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1d4ed8]"
                            />
                            <div
                                v-if="showClientDropdown"
                                class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"
                            >
                                <button
                                    v-for="client in filteredClients"
                                    :key="client.id"
                                    type="button"
                                    @click="selectClient(client.id)"
                                    class="block w-full border-b border-gray-50 px-4 py-2.5 text-left last:border-0 hover:bg-gray-50"
                                >
                                    <div class="text-sm font-bold text-gray-900">{{ client.name }}</div>
                                    <div class="mt-0.5 flex flex-wrap gap-2 text-[11px] text-gray-500">
                                        <span v-if="client.passport_number">Passport: {{ client.passport_number }}</span>
                                        <span v-if="client.mobile">· {{ client.mobile }}</span>
                                    </div>
                                </button>
                                <div v-if="filteredClients.length === 0" class="px-4 py-3 text-center text-sm italic text-gray-500">
                                    No client found
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="openClientModal"
                            title="Add new client"
                            class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white transition hover:bg-emerald-600"
                        >
                            <font-awesome-icon icon="plus" class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div v-if="selectedClient" class="mt-5 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="text-base font-bold text-gray-900">{{ selectedClient.name }}</div>
                            <div class="mt-1 text-sm text-gray-600">{{ selectedClient.mobile || 'No phone' }} · <span class="email-value">{{ selectedClient.email || 'No email' }}</span></div>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-blue-700 shadow-sm">
                            {{ selectedClient.accounts?.length || 0 }} account(s)
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm md:grid-cols-4 xl:grid-cols-5">
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Passport</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedClient.passport_number || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Phone</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedClient.mobile || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Agent</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedClient.agent_name || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Air Tickets</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedClient.ticket_count }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Payment Entries</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedClient.payment_history?.length || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-5 rounded-2xl border border-dashed border-gray-200 px-4 py-8 text-center text-sm text-gray-400">
                    Search and select a client to see all account balances.
                </div>
            </section>

            <template v-if="selectedClient">
                <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5">
                        <h2 class="text-lg font-bold text-gray-900">Combined Balance</h2>
                        <p class="text-sm text-gray-500">All service modules and air ticketing accounts together.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                        <div class="rounded-2xl bg-blue-50 px-4 py-4 text-blue-700">
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Total Billed</p>
                            <p class="amount-text mt-1.5 text-xl font-black">{{ money(selectedClient.combined_total) }}</p>
                        </div>
                        <div class="rounded-2xl bg-emerald-50 px-4 py-4 text-emerald-700">
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Total Collected</p>
                            <p class="amount-text mt-1.5 text-xl font-black">{{ money(selectedClient.combined_paid) }}</p>
                        </div>
                        <div class="rounded-2xl bg-amber-50 px-4 py-4 text-amber-700">
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Total Due</p>
                            <p class="amount-text mt-1.5 text-xl font-black">{{ money(selectedClient.combined_due) }}</p>
                        </div>
                        <!-- Internal figures: what the bookings cost us and what is left over. -->
                        <div class="rounded-2xl bg-slate-100 px-4 py-4 text-slate-700">
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Supplier Cost</p>
                            <p class="amount-text mt-1.5 text-xl font-black">{{ money(selectedClient.combined_cost) }}</p>
                        </div>
                        <div
                            class="rounded-2xl px-4 py-4"
                            :class="Number(selectedClient.combined_margin || 0) < 0 ? 'bg-red-50 text-red-700' : 'bg-violet-50 text-violet-700'"
                        >
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Margin</p>
                            <p class="amount-text mt-1.5 text-xl font-black">{{ money(selectedClient.combined_margin) }}</p>
                        </div>
                        <div class="rounded-2xl bg-gray-50 px-4 py-4 text-gray-700">
                            <p class="text-[10px] font-bold uppercase tracking-[0.15em] opacity-80">Accounts</p>
                            <p class="mt-1.5 text-xl font-black">{{ selectedClient.accounts?.length || 0 }}</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Category Summary</h2>
                            <p class="text-sm text-gray-500">Each module shows its own billed, paid, and due amount.</p>
                        </div>
                        <span class="text-xs font-semibold text-gray-400">{{ selectedClient.categories?.length || 0 }} categories</span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div
                            v-for="category in selectedClient.categories"
                            :key="category.key"
                            class="rounded-2xl border border-gray-100 p-4 transition hover:-translate-y-0.5 hover:shadow-sm"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', categoryTone(category).box]">
                                        <font-awesome-icon :icon="category.icon" :class="['h-4 w-4', categoryTone(category).icon]" />
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-bold text-gray-900">{{ category.label }}</h3>
                                        <p class="text-xs text-gray-500">{{ category.record_count }} record(s) · {{ category.payment_count }} payment(s)</p>
                                    </div>
                                </div>
                                <span :class="['rounded-full px-2.5 py-1 text-[10px] font-bold uppercase', categoryTone(category).badge]">
                                    {{ category.due_amount > 0 ? 'Due' : 'Clear' }}
                                </span>
                            </div>
                            <div class="mt-4 grid grid-cols-3 gap-2 text-xs">
                                <div>
                                    <p class="text-gray-400">Billed</p>
                                    <p class="amount-text mt-1 font-bold text-gray-800">{{ money(category.total_amount) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-400">Paid</p>
                                    <p class="amount-text mt-1 font-bold text-emerald-700">{{ money(category.paid_amount) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-400">Due</p>
                                    <p class="amount-text mt-1 font-bold text-amber-700">{{ money(category.due_amount) }}</p>
                                </div>
                            </div>
                            <div v-if="Number(category.cost_amount || 0) > 0" class="mt-3 grid grid-cols-2 gap-2 border-t border-gray-100 pt-3 text-xs">
                                <div>
                                    <p class="text-gray-400">Cost</p>
                                    <p class="amount-text mt-1 font-bold text-slate-700">{{ money(category.cost_amount) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-400">Margin</p>
                                    <p class="mt-1 font-bold" :class="Number(category.margin_amount) < 0 ? 'text-red-600' : 'text-violet-700'">
                                        <span class="amount-text">{{ money(category.margin_amount) }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Account-wise Due</h2>
                            <p class="text-sm text-gray-500">Every Visa, Hotel, Transport, Tour, Other, Client, and Air Ticket account.</p>
                        </div>
                        <span class="text-xs font-semibold text-gray-400">{{ selectedClient.accounts?.length || 0 }} account(s)</span>
                    </div>

                    <div v-if="!selectedClient.accounts?.length" class="rounded-2xl border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-400">
                        No payment account found for this client.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-4 py-3">Category / Account</th>
                                    <th class="px-4 py-3">Reference</th>
                                    <th class="px-4 py-3">Total</th>
                                    <th class="px-4 py-3">Paid</th>
                                    <th class="px-4 py-3">Due</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <tr v-for="account in selectedClient.accounts" :key="`${account.category_key}-${account.id}`" class="hover:bg-gray-50/60">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ account.category_label }}</div>
                                        <div class="mt-0.5 max-w-xs truncate text-xs text-gray-500">{{ account.name }} · {{ account.detail || '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ account.booking_ref || '—' }}</td>
                                    <td class="amount-text px-4 py-3 font-semibold text-gray-800">{{ money(account.total_amount, account.currency) }}</td>
                                    <td class="amount-text px-4 py-3 font-semibold text-emerald-700">{{ money(account.paid_amount, account.currency) }}</td>
                                    <td class="amount-text px-4 py-3 font-bold text-amber-700">{{ money(account.due_amount, account.currency) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold capitalize text-gray-600">
                                            {{ account.payment_status || account.status || 'unpaid' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <Link v-if="account.show_url && account.category_key !== 'client_account'" :href="account.show_url" class="mr-3 text-xs font-semibold text-gray-500 hover:text-gray-900">
                                            Details
                                        </Link>
                                        <Link :href="account.payment_url" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                            Payment
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                    <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">All Payment History</h2>
                                <p class="text-sm text-gray-500">Visa, Hotel, Transport, Tour, Others, Air Ticketing, and client account entries merged.</p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                                {{ selectedClient.payment_history?.length || 0 }} entry(s)
                            </span>
                        </div>

                        <div v-if="!selectedClient.payment_history?.length" class="rounded-2xl border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-400">
                            No payment recorded yet.
                        </div>

                        <div v-else class="max-h-[30rem] overflow-auto">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 z-10 bg-white">
                                    <tr class="border-b border-gray-100 bg-gray-50/70 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-4 py-3">Category / Account</th>
                                        <th class="px-4 py-3">Date</th>
                                        <th class="px-4 py-3">Amount</th>
                                        <th class="px-4 py-3">Method</th>
                                        <th class="px-4 py-3">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <tr v-for="payment in selectedClient.payment_history" :key="payment.history_key" class="hover:bg-gray-50/60">
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-900">{{ payment.category }}</div>
                                            <div class="mt-0.5 max-w-xs truncate text-xs text-gray-500">{{ payment.record }} · {{ payment.booking_ref }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ formatDate(payment.payment_date) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-semibold" :class="payment.is_refund ? 'text-red-600' : 'text-emerald-700'">
                                            {{ payment.is_refund ? '' : '+' }}<span class="amount-text">{{ money(payment.amount) }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ payment.payment_method || '—' }}</td>
                                        <td class="max-w-xs px-4 py-3 text-gray-500">{{ payment.notes || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="mb-5">
                            <h2 class="text-lg font-bold text-gray-900">Receive Payment</h2>
                            <p class="text-sm text-gray-500">Choose the exact service or ticket account so its due is updated correctly.</p>
                        </div>

                        <form @submit.prevent="submitPayment" class="space-y-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment For</label>
                                <select
                                    v-model="selectedTargetValue"
                                    @change="setPaymentTarget"
                                    class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    <option v-for="target in selectedClient.payment_targets" :key="targetValue(target)" :value="targetValue(target)">
                                        {{ target.label }} — Due <span class="amount-text">{{ money(target.due_amount, target.currency) }}</span>
                                    </option>
                                </select>
                            </div>

                            <div v-if="paymentForm.target_type === 'client'">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700">Client Account Total</label>
                                <input
                                    v-model="paymentForm.service_fee"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                                <p v-if="paymentForm.errors.service_fee" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.service_fee }}</p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Current Due</label>
                                    <input
                                        :value="money(previousDueAmount, selectedTarget?.currency)"
                                        type="text"
                                        readonly
                                        class="w-full cursor-not-allowed rounded-2xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-600"
                                    />
                                    <!-- Explain a due that is lower than the booking's own price. -->
                                    <p v-if="Number(selectedTarget?.discount_amount || 0) > 0" class="mt-1.5 text-xs text-amber-700">
                                        Fare <span class="amount-text">{{ money(selectedTarget.fare_amount, selectedTarget?.currency) }}</span> −
                                        <span class="amount-text">{{ money(selectedTarget.discount_amount, selectedTarget?.currency) }}</span> discount on
                                        invoice {{ selectedTarget.invoice_no }}.
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Pay Now</label>
                                    <input
                                        v-model="paymentForm.amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                    <p v-if="paymentForm.errors.amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.amount }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Method</label>
                                    <select
                                        v-model="paymentForm.payment_method"
                                        class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    >
                                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ method }}</option>
                                    </select>
                                    <p v-if="paymentForm.errors.payment_method" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_method }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Date</label>
                                    <input
                                        v-model="paymentForm.payment_date"
                                        type="date"
                                        class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                    <p v-if="paymentForm.errors.payment_date" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_date }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 rounded-2xl bg-gray-50 p-4 text-sm">
                                <div>
                                    <p class="text-xs text-gray-400">This Payment</p>
                                    <p class="amount-text mt-1 font-bold text-blue-700">{{ money(paymentForm.amount, selectedTarget?.currency) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-400">Due After</p>
                                    <p class="amount-text mt-1 font-bold text-amber-700">{{ money(liveDueAmount, selectedTarget?.currency) }}</p>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700">Notes</label>
                                <textarea
                                    v-model="paymentForm.notes"
                                    rows="3"
                                    class="w-full resize-none rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Optional notes about this collection..."
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="paymentForm.processing || previousDueAmount <= 0"
                                class="inline-flex items-center gap-2 rounded-full bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af] disabled:opacity-60"
                            >
                                <font-awesome-icon v-if="paymentForm.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                                Record Payment
                            </button>
                        </form>
                    </section>
                </div>
            </template>
        </div>
    </div>

    <Teleport to="body">
        <div v-if="clientModal.open" class="fixed inset-0 z-[60] flex items-center justify-center p-4" @click.self="closeClientModal">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-900">Add New Client</h3>
                    <button type="button" @click="closeClientModal" class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                        <font-awesome-icon icon="xmark" class="h-4 w-4" />
                    </button>
                </div>

                <p v-if="clientModal.error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{{ clientModal.error }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Full Name <span class="text-red-500">*</span></label>
                        <input v-model="clientModal.fields.name" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="Client full name" />
                        <p v-if="clientModal.errors.name" class="mt-1 text-xs text-red-600">{{ clientModal.errors.name[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Passport Number <span class="text-red-500">*</span></label>
                        <input v-model="clientModal.fields.passport_number" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm font-mono" placeholder="e.g. AB1234567" />
                        <p v-if="clientModal.errors.passport_number" class="mt-1 text-xs text-red-600">{{ clientModal.errors.passport_number[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Mobile</label>
                        <input v-model="clientModal.fields.mobile" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="+880..." />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
                        <input v-model="clientModal.fields.email" type="email" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="client@example.com" />
                        <p v-if="clientModal.errors.email" class="mt-1 text-xs text-red-600">{{ clientModal.errors.email[0] }}</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="closeClientModal" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button type="button" @click="submitClientModal" :disabled="clientModal.processing" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
                        <font-awesome-icon v-if="clientModal.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                        {{ clientModal.processing ? 'Saving...' : 'Save & Select' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';
import axios from 'axios';

const props = defineProps({
    clients: Array,
    selectedClient: Object,
    selectedClientId: Number,
    preselectedTarget: { type: Object, default: null },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const search = ref('');
const showClientDropdown = ref(false);
const clientDropdownRef = ref(null);
const selectedTargetValue = ref('');
const clientList = ref([...(props.clients ?? [])]);
const paymentMethods = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket', 'Upay', 'Card', 'Other'];

const paymentForm = useForm({
    client_id: props.selectedClient?.id ?? '',
    target_type: 'client',
    target_key: 'client_account',
    target_id: props.selectedClient?.id ?? '',
    service_fee: props.selectedClient?.service_fee ?? '',
    amount: '',
    payment_method: 'Cash',
    payment_date: new Date().toISOString().split('T')[0],
    notes: '',
});

const filteredClients = computed(() => {
    const query = (search.value || '').trim().toLowerCase();
    if (!query) return clientList.value;

    return clientList.value.filter((client) =>
        [client.name, client.passport_number, client.mobile]
            .some((value) => String(value ?? '').toLowerCase().includes(query))
    );
});

const selectedTarget = computed(() => {
    return (props.selectedClient?.payment_targets || []).find((target) => targetValue(target) === selectedTargetValue.value) || null;
});

const clientAccountCategory = computed(() => {
    return (props.selectedClient?.categories || []).find((category) => category.key === 'client_account') || null;
});

const previousDueAmount = computed(() => {
    if (!selectedTarget.value) return 0;

    if (selectedTarget.value.type === 'client') {
        const total = Number(paymentForm.service_fee || clientAccountCategory.value?.total_amount || 0);
        return Math.max(0, total - Number(clientAccountCategory.value?.paid_amount || 0));
    }

    return Number(selectedTarget.value.due_amount || 0);
});

const liveDueAmount = computed(() => Math.max(0, previousDueAmount.value - Number(paymentForm.amount || 0)));

watch(
    () => props.selectedClient,
    (client) => {
        paymentForm.client_id = client?.id ?? '';
        paymentForm.service_fee = client?.service_fee ?? '';
        paymentForm.payment_method = 'Cash';
        paymentForm.notes = '';
        paymentForm.clearErrors();

        if (client) {
            search.value = client.name || '';

            const targets = client.payment_targets || [];
            // Arriving from the outstanding-dues report, the clicked account wins.
            const wanted = props.preselectedTarget;
            const target = (wanted
                    ? targets.find((item) => item.key === wanted.key && Number(item.id) === Number(wanted.id))
                    : null)
                ?? targets.find((item) => Number(item.due_amount || 0) > 0)
                ?? targets[0];

            if (target) {
                selectedTargetValue.value = targetValue(target);
                setPaymentTarget();
            }
        } else {
            selectedTargetValue.value = '';
            paymentForm.amount = '';
        }
    },
    { immediate: true }
);

function targetValue(target) {
    return `${target.type}|${target.key}|${target.id}`;
}

function setPaymentTarget() {
    const target = selectedTarget.value;
    if (!target) return;

    paymentForm.target_type = target.type;
    paymentForm.target_key = target.key;
    paymentForm.target_id = target.id;
    // Left empty on purpose: staff type what the customer actually pays.
    paymentForm.amount = '';
}

function selectClient(clientId) {
    showClientDropdown.value = false;
    router.get('/accounting/client-payments', { client_id: clientId }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function submitPayment() {
    paymentForm.post('/accounting/client-payments', { preserveScroll: true });
}

function categoryTone(category) {
    const tones = {
        violet: { box: 'bg-violet-50', icon: 'text-violet-600', badge: 'bg-violet-50 text-violet-700' },
        teal: { box: 'bg-teal-50', icon: 'text-teal-600', badge: 'bg-teal-50 text-teal-700' },
        amber: { box: 'bg-amber-50', icon: 'text-amber-600', badge: 'bg-amber-50 text-amber-700' },
        rose: { box: 'bg-rose-50', icon: 'text-rose-600', badge: 'bg-rose-50 text-rose-700' },
        indigo: { box: 'bg-indigo-50', icon: 'text-indigo-600', badge: 'bg-indigo-50 text-indigo-700' },
        sky: { box: 'bg-sky-50', icon: 'text-sky-600', badge: 'bg-sky-50 text-sky-700' },
        emerald: { box: 'bg-emerald-50', icon: 'text-emerald-600', badge: 'bg-emerald-50 text-emerald-700' },
    };

    return tones[category.color] || tones.indigo;
}

function money(value, currency = 'BDT') {
    const formatted = new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

    return currency === 'BDT' ? `${formatted}` : `${currency || 'BDT'} ${formatted}`;
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

// ---- Quick-create client modal ----
const clientModal = reactive({
    open: false,
    processing: false,
    error: '',
    errors: {},
    fields: { name: '', passport_number: '', mobile: '', email: '' },
});

function openClientModal() {
    clientModal.error = '';
    clientModal.errors = {};
    clientModal.fields = { name: '', passport_number: '', mobile: '', email: '' };
    clientModal.open = true;
}

function closeClientModal() {
    clientModal.open = false;
}

async function submitClientModal() {
    clientModal.processing = true;
    clientModal.error = '';
    clientModal.errors = {};

    try {
        const { data } = await axios.post(route('clients.quick-store'), clientModal.fields);
        clientList.value.push({
            id: data.client.id,
            name: data.client.name,
            passport_number: data.client.passport_number,
            mobile: data.client.mobile,
            email: data.client.email,
        });
        closeClientModal();
        selectClient(data.client.id);
    } catch (error) {
        if (error.response?.status === 422) {
            clientModal.errors = error.response.data.errors || {};
            clientModal.error = 'Please correct the highlighted fields.';
        } else {
            clientModal.error = error.response?.data?.message || 'Could not create client. Please try again.';
        }
    } finally {
        clientModal.processing = false;
    }
}

function handleOutsideClick(event) {
    if (clientDropdownRef.value && !clientDropdownRef.value.contains(event.target)) {
        showClientDropdown.value = false;
    }
}

onMounted(() => document.addEventListener('mousedown', handleOutsideClick));
onBeforeUnmount(() => document.removeEventListener('mousedown', handleOutsideClick));
</script>
