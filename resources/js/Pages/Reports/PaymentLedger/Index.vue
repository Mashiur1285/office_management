<template>
    <Head :title="reportMeta.title" />

    <div class="min-h-screen bg-[#f5f6f8] px-4 py-8 text-gray-800 md:px-6 lg:px-8">
        <div class="mx-auto max-w-[1600px] space-y-6">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end no-print">
                <div>
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.22em] text-blue-600">Reports / Collections</p>
                    <h1 class="text-[32px] font-bold leading-none tracking-tight text-gray-900">{{ reportMeta.title }}</h1>
                    <p class="mt-2 text-sm text-gray-500">{{ reportMeta.subtitle }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a :href="exportUrl('csv')" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                        <span class="text-emerald-600">▣</span>
                        Excel / CSV
                    </a>
                    <a :href="exportUrl('pdf')" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                        <span class="text-rose-600">▤</span>
                        PDF
                    </a>
                    <button type="button" class="inline-flex items-center gap-2 rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800" @click="printReport">
                        Print
                    </button>
                </div>
            </div>

            <div class="rounded-[22px] border border-gray-100 bg-white p-5 shadow-sm no-print">
                <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Report filters</h2>
                        <p class="text-xs text-gray-500">{{ isDueReport ? 'Due balances are calculated as of the selected end date.' : 'Choose a date range and narrow the report when needed.' }}</p>
                    </div>
                    <button type="button" class="text-xs font-bold uppercase tracking-wider text-blue-700 hover:text-blue-900" @click="allTime">
                        {{ isDueReport ? 'Current balance' : 'View all time' }}
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6">
                    <label class="xl:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">Search</span>
                        <input v-model="form.search" type="search" placeholder="Client, booking ref, note..." class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100" />
                    </label>
                    <label v-if="!isDueReport">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">From</span>
                        <input v-model="form.from" type="date" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100" @change="form.period = 'range'" />
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">{{ isDueReport ? 'As of' : 'To' }}</span>
                        <input v-model="form.to" type="date" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100" @change="form.period = 'range'" />
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">Service</span>
                        <select v-model="form.service" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100">
                            <option value="all">All services</option>
                            <option v-for="service in serviceOptions" :key="service.value" :value="service.value">{{ service.label }}</option>
                        </select>
                    </label>
                    <label v-if="!isDueReport">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">Method</span>
                        <select v-model="form.method" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100">
                            <option value="all">All methods</option>
                            <option v-for="method in methodOptions" :key="method" :value="method">{{ method }}</option>
                        </select>
                    </label>
                    <label v-if="!isDueReport">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">Entry type</span>
                        <select v-model="form.type" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100">
                            <option value="all">Payments & refunds</option>
                            <option value="payment">Payments only</option>
                            <option value="refund">Refunds only</option>
                        </select>
                    </label>
                    <label v-if="!isDueReport">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-500">Source</span>
                        <select v-model="form.source" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100">
                            <option value="all">All sources</option>
                            <option value="client">Client</option>
                            <option value="agent">Agent</option>
                        </select>
                    </label>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                    <button type="button" class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50" @click="allTime">
                        {{ isDueReport ? 'Current balance' : 'Clear dates' }}
                    </button>
                    <button type="button" class="rounded-xl bg-blue-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" @click="applyFilters">
                        Apply filters
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-if="!isDueReport" class="rounded-[20px] border border-blue-100 bg-blue-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Total received</p>
                    <p class="amount-text mt-2 text-2xl font-bold text-blue-900">{{ money(summary.total_received) }}</p>
                    <p class="mt-1 text-xs text-blue-700">{{ summary.transaction_count || 0 }} matching entries</p>
                </div>
                <div v-if="!isDueReport" class="rounded-[20px] border border-rose-100 bg-rose-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">Refunds</p>
                    <p class="amount-text mt-2 text-2xl font-bold text-rose-900">{{ money(summary.total_refunded) }}</p>
                    <p class="mt-1 text-xs text-rose-700">Returned to client/agent</p>
                </div>
                <div v-if="!isDueReport" class="rounded-[20px] border border-emerald-100 bg-emerald-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Net collection</p>
                    <p class="amount-text mt-2 text-2xl font-bold text-emerald-900">{{ money(summary.net_collection) }}</p>
                    <p class="mt-1 text-xs text-emerald-700">Received less refunds</p>
                </div>
                <div v-if="isDueReport || isServiceReport" class="rounded-[20px] border border-amber-100 bg-amber-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Outstanding due</p>
                    <p class="amount-text mt-2 text-2xl font-bold text-amber-900">{{ money(summary.outstanding_due) }}</p>
                    <p class="mt-1 text-xs text-amber-700">{{ summary.due_accounts || 0 }} open accounts</p>
                </div>
                <div v-if="isDueReport" class="rounded-[20px] border border-violet-100 bg-violet-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-violet-700">Due clients</p>
                    <p class="mt-2 text-2xl font-bold text-violet-900">{{ summary.due_clients || 0 }}</p>
                    <p class="mt-1 text-xs text-violet-700">Unique customers with balance</p>
                </div>
                <div v-if="isDueReport" class="rounded-[20px] border border-orange-100 bg-orange-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-orange-700">Open accounts</p>
                    <p class="mt-2 text-2xl font-bold text-orange-900">{{ summary.due_accounts || 0 }}</p>
                    <p class="mt-1 text-xs text-orange-700">Bookings requiring follow-up</p>
                </div>
                <div v-if="isLedgerReport || isMethodReport" class="rounded-[20px] border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Entries</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ summary.transaction_count || 0 }}</p>
                    <p class="mt-1 text-xs text-slate-600">Payments and refunds</p>
                </div>
            </div>

            <div v-if="isMethodReport" class="grid grid-cols-1 gap-6 xl:grid-cols-[1.45fr_1fr]">
                <section class="overflow-hidden rounded-[22px] border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-gray-900">Collections by payment method</h2>
                        <p class="mt-1 text-xs text-gray-500">Cash, Card, bank and mobile financial services in the selected period.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-6 py-3">Method</th>
                                    <th class="px-6 py-3 text-right">Entries</th>
                                    <th class="px-6 py-3 text-right">Received</th>
                                    <th class="px-6 py-3 text-right">Refunds</th>
                                    <th class="px-6 py-3 text-right">Net</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in methodBreakdown" :key="row.method" class="hover:bg-gray-50/60">
                                    <td class="px-6 py-3.5 font-semibold text-gray-800">{{ row.method }}</td>
                                    <td class="px-6 py-3.5 text-right text-gray-500">{{ row.transaction_count }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right font-semibold text-blue-700">{{ money(row.received) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right font-semibold text-rose-600">{{ money(row.refunded) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right font-bold text-emerald-700">{{ money(row.net) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-[22px] border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5">
                        <h2 class="text-lg font-bold text-gray-900">Collection sources</h2>
                        <p class="mt-1 text-xs text-gray-500">Who the money was collected from.</p>
                    </div>
                    <div v-if="sourceBreakdown.length" class="space-y-4">
                        <div v-for="row in sourceBreakdown" :key="row.source" class="rounded-2xl border border-gray-100 bg-gray-50/70 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="font-bold text-gray-900">{{ row.label }}</p>
                                    <p class="amount-text mt-1 text-xs text-gray-500">{{ row.transaction_count }} entries · {{ money(row.refunded) }} refunded</p>
                                </div>
                                <p class="amount-text text-lg font-bold text-emerald-700">{{ money(row.net) }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="rounded-2xl bg-gray-50 p-6 text-center text-sm text-gray-500">No collection entries for this period.</div>
                </section>
            </div>

            <section v-if="isServiceReport" class="overflow-hidden rounded-[22px] border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-5">
                    <h2 class="text-lg font-bold text-gray-900">Service-wise financial summary</h2>
                    <p class="mt-1 text-xs text-gray-500">Collections and open receivables across Air Ticketing, Visa, Hotel, Transport, Tour and Others.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Service</th>
                                <th class="px-6 py-3 text-right">Entries</th>
                                <th class="px-6 py-3 text-right">Received</th>
                                <th class="px-6 py-3 text-right">Refunds</th>
                                <th class="px-6 py-3 text-right">Net</th>
                                <th class="px-6 py-3 text-right">Outstanding due</th>
                                <th class="px-6 py-3 text-right">Open accounts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="row in serviceBreakdown" :key="row.module" class="hover:bg-gray-50/60">
                                <td class="px-6 py-4 font-bold text-gray-900">{{ row.label }}</td>
                                <td class="px-6 py-4 text-right text-gray-500">{{ row.transaction_count }}</td>
                                <td class="amount-text px-6 py-4 text-right font-semibold text-blue-700">{{ money(row.received) }}</td>
                                <td class="amount-text px-6 py-4 text-right font-semibold text-rose-600">{{ money(row.refunded) }}</td>
                                <td class="amount-text px-6 py-4 text-right font-bold text-emerald-700">{{ money(row.net) }}</td>
                                <td class="amount-text px-6 py-4 text-right font-bold text-amber-700">{{ money(row.outstanding_due) }}</td>
                                <td class="px-6 py-4 text-right text-gray-600">{{ row.due_accounts }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div v-if="isDueReport" class="grid grid-cols-1 gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                <section class="overflow-hidden rounded-[22px] border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-gray-900">Due by client</h2>
                        <p class="mt-1 text-xs text-gray-500">Prioritised by outstanding amount.</p>
                    </div>
                    <div class="max-h-[460px] overflow-auto">
                        <table class="w-full min-w-[620px] text-left text-sm">
                            <thead class="sticky top-0 border-b border-gray-100 bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-6 py-3">Client</th>
                                    <th class="px-6 py-3 text-right">Accounts</th>
                                    <th class="px-6 py-3 text-right">Billed</th>
                                    <th class="px-6 py-3 text-right">Paid</th>
                                    <th class="px-6 py-3 text-right">Due</th>
                                    <th class="px-6 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in dueClients" :key="`${row.client_id || 'unlinked'}-${row.client_name}`" class="hover:bg-amber-50/50">
                                    <td class="px-6 py-3.5">
                                        <p class="font-semibold text-gray-900">{{ row.client_name }}</p>
                                        <p v-if="row.client_mobile" class="mt-0.5 text-xs text-gray-500">{{ row.client_mobile }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 text-right text-gray-500">{{ row.account_count }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right text-gray-600">{{ money(row.billed) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right text-emerald-700">{{ money(row.paid) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right font-bold text-amber-700">{{ money(row.due) }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <Link
                                            v-if="row.payment_url"
                                            :href="row.payment_url"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700"
                                            title="Collect payment for this client"
                                        >
                                            <font-awesome-icon icon="wallet" class="w-3 h-3" />
                                            Payment
                                        </Link>
                                        <span v-else class="text-xs text-gray-300">—</span>
                                    </td>
                                </tr>
                                <tr v-if="!dueClients.length">
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No outstanding client due.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="overflow-hidden rounded-[22px] border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-gray-900">Outstanding accounts</h2>
                        <p class="mt-1 text-xs text-gray-500">Booking-level detail for collection follow-up.</p>
                    </div>
                    <div class="max-h-[460px] overflow-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="sticky top-0 border-b border-gray-100 bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-6 py-3">Client / service</th>
                                    <th class="px-6 py-3">Reference</th>
                                    <th class="px-6 py-3 text-right">Total</th>
                                    <th class="px-6 py-3 text-right">Paid</th>
                                    <th class="px-6 py-3 text-right">Due</th>
                                    <th class="px-6 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in dueAccounts" :key="`${row.module}-${row.record_id}`" class="hover:bg-amber-50/50">
                                    <td class="px-6 py-3.5">
                                        <p class="font-semibold text-gray-900">{{ row.client_name }}</p>
                                        <p class="mt-0.5 text-xs text-blue-700">{{ row.module_label }} · {{ row.description || '—' }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 font-mono text-xs text-gray-600">{{ row.reference }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right text-gray-600">{{ money(row.total_amount) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right text-emerald-700">{{ money(row.paid_amount) }}</td>
                                    <td class="amount-text px-6 py-3.5 text-right font-bold text-amber-700">{{ money(row.due_amount) }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <Link
                                            v-if="row.payment_url"
                                            :href="row.payment_url"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700"
                                            title="Collect payment for this client"
                                        >
                                            <font-awesome-icon icon="wallet" class="w-3 h-3" />
                                            Payment
                                        </Link>
                                        <span v-else class="text-xs text-gray-300">—</span>
                                    </td>
                                </tr>
                                <tr v-if="!dueAccounts.length">
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No outstanding account found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section v-if="isLedgerReport" class="overflow-hidden rounded-[22px] border border-gray-100 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Transaction ledger</h2>
                        <p class="mt-1 text-xs text-gray-500">Chronological audit trail of every payment and refund.</p>
                    </div>
                    <p class="text-xs font-semibold text-gray-500">{{ transactions.total || 0 }} total entries</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1200px] text-left text-sm">
                        <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Type</th>
                                <th class="px-6 py-3">Client / service</th>
                                <th class="px-6 py-3">Reference</th>
                                <th class="px-6 py-3">Source</th>
                                <th class="px-6 py-3">Method</th>
                                <th class="px-6 py-3 text-right">Amount</th>
                                <th class="px-6 py-3">Recorded by</th>
                                <th class="px-6 py-3">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="row in transactionRows" :key="row.id" class="hover:bg-gray-50/60">
                                <td class="whitespace-nowrap px-6 py-4 text-gray-600">{{ row.payment_date || '—' }}</td>
                                <td class="px-6 py-4">
                                    <span :class="row.type === 'refund' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'" class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold">{{ row.type_label }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-gray-900">{{ row.client_name }}</p>
                                    <p class="mt-0.5 text-xs text-blue-700">{{ row.module_label }} · {{ row.description || '—' }}</p>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-gray-600">{{ row.reference }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ row.source_label }}</td>
                                <td class="px-6 py-4 font-semibold text-gray-700">{{ row.payment_method }}</td>
                                <td :class="row.type === 'refund' ? 'text-rose-600' : 'text-emerald-700'" class="amount-text px-6 py-4 text-right font-bold">{{ row.type === 'refund' ? '' : '+' }}{{ money(row.amount) }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ row.created_by }}</td>
                                <td class="max-w-[220px] truncate px-6 py-4 text-gray-500" :title="row.notes">{{ row.notes || '—' }}</td>
                            </tr>
                            <tr v-if="!transactionRows.length">
                                <td colspan="9" class="px-6 py-12 text-center text-sm text-gray-500">No payment or refund entries match these filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="transactions.last_page > 1" class="flex flex-col gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between no-print">
                    <p class="text-xs text-gray-500">Showing {{ transactions.from }}–{{ transactions.to }} of {{ transactions.total }}</p>
                    <div class="flex items-center gap-2">
                        <button type="button" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 disabled:cursor-not-allowed disabled:opacity-40" :disabled="transactions.current_page <= 1" @click="changePage(transactions.current_page - 1)">Previous</button>
                        <span class="rounded-lg bg-gray-50 px-3 py-2 text-xs font-bold text-gray-700">{{ transactions.current_page }} / {{ transactions.last_page }}</span>
                        <button type="button" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 disabled:cursor-not-allowed disabled:opacity-40" :disabled="transactions.current_page >= transactions.last_page" @click="changePage(transactions.current_page + 1)">Next</button>
                    </div>
                </div>
            </section>

            <p class="text-right text-xs text-gray-400 no-print">{{ reportFooter }}</p>
        </div>
    </div>
</template>

<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps({
    report_view: { type: String, default: 'ledger' },
    report_meta: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    method_breakdown: { type: Array, default: () => [] },
    service_breakdown: { type: Array, default: () => [] },
    source_breakdown: { type: Array, default: () => [] },
    due_clients: { type: Array, default: () => [] },
    due_accounts: { type: Array, default: () => [] },
    transactions: { type: Object, default: () => ({ data: [] }) },
    filters: { type: Object, default: () => ({}) },
    method_options: { type: Array, default: () => [] },
    service_options: { type: Array, default: () => [] },
});

const reportView = computed(() => props.report_view || 'ledger');
const reportMeta = computed(() => ({
    title: props.report_meta?.title || 'Payment Ledger',
    subtitle: props.report_meta?.subtitle || 'Chronological audit trail of every payment and refund.',
    path: props.report_meta?.path || '/reports/payment-ledger',
}));
const isLedgerReport = computed(() => reportView.value === 'ledger');
const isMethodReport = computed(() => reportView.value === 'methods');
const isDueReport = computed(() => reportView.value === 'dues');
const isServiceReport = computed(() => reportView.value === 'services');
const summary = computed(() => props.summary || {});
const methodBreakdown = computed(() => props.method_breakdown || []);
const serviceBreakdown = computed(() => props.service_breakdown || []);
const sourceBreakdown = computed(() => props.source_breakdown || []);
const dueClients = computed(() => props.due_clients || []);
const dueAccounts = computed(() => props.due_accounts || []);
const transactionRows = computed(() => props.transactions?.data || []);
const methodOptions = computed(() => props.method_options || []);
const serviceOptions = computed(() => props.service_options || []);

const form = reactive({
    search: props.filters?.search || '',
    from: props.filters?.from || '',
    to: props.filters?.to || '',
    period: props.filters?.period || 'range',
    service: props.filters?.service || 'all',
    method: props.filters?.method || 'all',
    source: props.filters?.source || 'all',
    type: props.filters?.type || 'all',
    per_page: props.filters?.per_page || 50,
});

const paramsObject = (page = 1) => ({
    search: form.search || undefined,
    from: form.period === 'all' ? undefined : (form.from || undefined),
    to: form.period === 'all' ? undefined : (form.to || undefined),
    all_time: form.period === 'all' ? 1 : undefined,
    service: form.service !== 'all' ? form.service : undefined,
    method: form.method !== 'all' ? form.method : undefined,
    source: form.source !== 'all' ? form.source : undefined,
    type: form.type !== 'all' ? form.type : undefined,
    per_page: form.per_page,
    page,
});

const exportUrl = (type) => {
    const params = new URLSearchParams();
    Object.entries(paramsObject()).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') params.set(key, value);
    });
    params.set('report_view', reportView.value);
    if (type === 'pdf') params.set('type', 'pdf');
    return `/reports/payment-ledger/export?${params.toString()}`;
};

const applyFilters = () => {
    router.get(reportMeta.value.path, paramsObject(1), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const allTime = () => {
    form.period = 'all';
    form.from = '';
    form.to = '';
    applyFilters();
};

const changePage = (page) => {
    router.get(reportMeta.value.path, paramsObject(page), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const printReport = () => window.print();

const reportFooter = computed(() => {
    if (isDueReport.value) return `Outstanding balances as of ${summary.value.as_of || 'today'}`;
    if (isMethodReport.value) return 'Collections grouped by payment method · Net = payments less refunds';
    if (isServiceReport.value) return 'Collections and open receivables grouped by service';
    return 'Chronological payment and refund audit trail';
});

const money = (value) => {
    const amount = Number(value || 0);
    return `${new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount)}`;
};
</script>

<style>
@media print {
    .no-print {
        display: none !important;
    }

    body {
        background: #fff !important;
    }

    table {
        page-break-inside: auto;
    }

    tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
}
</style>
