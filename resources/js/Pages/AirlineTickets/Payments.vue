<template>
    <Head title="Air Ticket Payments" />

    <div class="min-h-screen bg-[#f5f6f8] px-4 py-8 md:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-[32px] font-bold tracking-tight text-gray-900">Air Ticket Payments</h1>
                    <p class="text-sm text-gray-500">Track ticket price, receive payments, and manage due collections.</p>
                </div>
                <Link
                    href="/airline-tickets/create"
                    class="inline-flex w-fit items-center gap-2 rounded-full bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af]"
                >
                    <font-awesome-icon icon="plus" class="h-3.5 w-3.5" />
                    Add Ticket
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
                        <h2 class="text-lg font-bold text-gray-900">Select Ticket</h2>
                        <p class="text-sm text-gray-500">Search by passenger name, phone, PNR, or ticket number.</p>
                    </div>
                    <div class="relative w-full lg:max-w-xl" ref="ticketDropdownRef">
                        <input
                            ref="ticketSearchRef"
                            v-model="search"
                            @focus="showTicketDropdown = true"
                            type="text"
                            placeholder="Search ticket..."
                            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm transition-shadow focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1d4ed8]"
                        />
                        <div
                            v-if="showTicketDropdown"
                            class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"
                        >
                            <button
                                v-for="ticket in filteredTickets"
                                :key="ticket.id"
                                type="button"
                                @click="selectTicket(ticket.id)"
                                class="block w-full border-b border-gray-50 px-4 py-2 text-left last:border-0 hover:bg-gray-50"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="text-sm font-bold text-gray-900">{{ ticket.passenger_name }}</div>
                                    <span
                                        class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="listPaymentStatus(ticket).class"
                                    >
                                        {{ listPaymentStatus(ticket).label }}<span v-if="Number(ticket.due_amount) > 0" class="amount-text"> · {{ money(ticket.due_amount) }}</span>
                                    </span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-gray-500">
                                    {{ ticket.passenger_phone || 'No phone' }}
                                    <span v-if="ticket.passenger_email"> · <span class="email-value">{{ ticket.passenger_email }}</span></span>
                                </div>
                                <div class="mt-1 flex flex-wrap gap-2 text-[11px] text-gray-500">
                                    <span>{{ ticket.flight_number }}</span>
                                    <span v-if="ticket.pnr">PNR: {{ ticket.pnr }}</span>
                                    <span v-if="ticket.ticket_number">Ticket: {{ ticket.ticket_number }}</span>
                                </div>
                            </button>
                            <div v-if="filteredTickets.length === 0" class="px-4 py-3 text-center text-sm italic text-gray-500">
                                No ticket found
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="selectedTicket" class="mt-5 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <div class="text-base font-bold text-gray-900">{{ selectedTicket.passenger_name }}</div>
                            <div class="mt-1 text-sm text-gray-600">
                                {{ selectedTicket.airline_name }} · {{ selectedTicket.flight_number }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-blue-700 shadow-sm">
                                Selected
                            </span>
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold capitalize text-gray-700 shadow-sm">
                                {{ selectedTicket.status }}
                            </span>
                            <span class="rounded-full px-3 py-1 text-xs font-bold shadow-sm" :class="ticketPaymentStatus.class">
                                {{ ticketPaymentStatus.label }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm md:grid-cols-4 xl:grid-cols-6">
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Phone</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedTicket.passenger_phone || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Email</p>
                            <p class="email-value mt-1 break-all font-semibold text-gray-800">{{ selectedTicket.passenger_email || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">PNR</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedTicket.pnr || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Ticket No.</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedTicket.ticket_number || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Route</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ selectedTicket.origin }} → {{ selectedTicket.destination }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Flight Date</p>
                            <p class="mt-1 font-semibold text-gray-800">{{ formatDate(selectedTicket.flight_date) }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-5 rounded-2xl border border-dashed border-gray-200 px-4 py-8 text-center text-sm text-gray-400">
                    Search and select a ticket from the field above.
                </div>
            </section>

            <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
                <section class="space-y-6">
                    <div v-if="selectedTicket" class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="flex flex-col gap-4 border-b border-gray-100 pb-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-xl font-bold text-gray-900">{{ selectedTicket.passenger_name }}</h2>
                                    <p class="text-sm text-gray-500">
                                        {{ selectedTicket.airline_name }} · {{ selectedTicket.flight_number }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold capitalize text-blue-700">
                                        {{ selectedTicket.status }}
                                    </span>
                                    <span class="rounded-full px-3 py-1 text-xs font-bold" :class="ticketPaymentStatus.class">
                                        {{ ticketPaymentStatus.label }}
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 text-sm md:grid-cols-3">
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Phone</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ selectedTicket.passenger_phone || '—' }}</p>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Ticket No.</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900 font-mono">{{ selectedTicket.ticket_number || '—' }}</p>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">PNR</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900 font-mono">{{ selectedTicket.pnr || '—' }}</p>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Route</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ selectedTicket.origin }} → {{ selectedTicket.destination }}</p>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Flight Date</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ formatDate(selectedTicket.flight_date) }}</p>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Client</p>
                                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ selectedTicket.client_name || '—' }}</p>
                                </div>
                            </div>

                            <div v-if="selectedTicket.passengers?.length" class="rounded-2xl bg-gray-50 p-4">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500">Passengers Under This Ticket</p>
                                <div class="space-y-2">
                                    <div v-for="(passenger, index) in selectedTicket.passengers" :key="index" class="flex flex-wrap items-center gap-2 text-sm text-gray-700">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-white text-xs font-bold text-blue-700">{{ index + 1 }}</span>
                                        <span class="font-semibold text-gray-900">{{ passenger.passenger_name || '—' }}</span>
                                        <span class="text-gray-400">·</span>
                                        <span class="font-mono">{{ passenger.ticket_number || 'No ticket no.' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-2xl bg-blue-50 px-4 py-3 text-blue-700">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">
                                    {{ selectedTicket.invoiced_amount != null ? 'Invoiced' : 'Ticket Price' }}
                                </p>
                                <p class="mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">
                                    <span class="amount-text">{{ money(selectedTicket.invoiced_amount != null ? Number(selectedTicket.invoiced_amount) : Number(paymentForm.total_amount || selectedTicket.total_amount || 0)) }}</span>
                                </p>
                            </div>
                            <div class="rounded-2xl bg-emerald-50 px-4 py-3 text-emerald-700">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">Paid</p>
                                <p class="amount-text mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">{{ money(selectedTicket.paid_amount || 0) }}</p>
                            </div>
                            <div
                                class="rounded-2xl px-4 py-3"
                                :class="previousDueAmount > 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-gray-50 text-gray-500'"
                            >
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] opacity-80">Due</p>
                                <p class="amount-text mt-1.5 break-words text-[clamp(0.9rem,1.35vw,1.15rem)] font-black leading-tight tracking-tight">{{ money(previousDueAmount) }}</p>
                            </div>
                        </div>

                        <!-- The invoice, not the fare, decides what is still owed. -->
                        <div v-if="invoiceDiscount > 0" class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                            <p class="font-bold">Discounted on invoice {{ selectedTicket.invoice_no }}</p>
                            <p class="mt-1">
                                Fare <span class="amount-text">{{ money(selectedTicket.fare_amount) }}</span>
                                − discount <span class="amount-text">{{ money(invoiceDiscount) }}</span>
                                = <span class="amount-text font-bold">{{ money(selectedTicket.invoiced_amount) }}</span> payable.
                                Collect at most <span class="amount-text">{{ money(selectedTicket.due_amount) }}</span>.
                            </p>
                        </div>

                        <div v-if="Number(selectedTicket.credit_amount || 0) > 0" class="mt-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
                            <p class="amount-text font-bold">Overpaid by {{ money(selectedTicket.credit_amount) }}</p>
                            <p class="mt-1">More was collected than this booking is billed for. Refund it, or carry it to the next invoice.</p>
                        </div>
                    </div>
                </section>

                <section class="space-y-6">
                    <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="mb-5">
                            <h2 class="text-lg font-bold text-gray-900">Receive Payment</h2>
                            <p class="text-sm text-gray-500">Set ticket price, internal cost, and record the amount collected today.</p>
                        </div>

                        <form @submit.prevent="submitPayment" class="space-y-4">
                            <div v-if="!selectedTicket" class="rounded-2xl border border-dashed border-gray-200 px-4 py-6 text-sm text-gray-500">
                                Select a ticket first to record payment.
                            </div>

                            <template v-else>

                                <!-- Nothing can be collected: say so loudly, and close the form. -->
                                <div v-if="collectionBlocked" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3">
                                    <p class="flex items-center gap-2 text-sm font-bold text-rose-800">
                                        <font-awesome-icon icon="ban" class="h-3.5 w-3.5" />
                                        {{ collectionBlockedTitle }}
                                    </p>
                                    <p class="mt-1 text-xs text-rose-700">{{ collectionBlockedReason }}</p>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Ticket Price</label>
                                        <input
                                            v-model="paymentForm.total_amount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p v-if="paymentForm.errors.total_amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.total_amount }}</p>
                                        <p v-if="isPricingLocked" class="mt-1 text-xs text-amber-700">
                                            Set by invoice {{ selectedTicket.invoice_no }} — change the invoice to change the price.
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">VAT (%)</label>
                                        <input
                                            v-model="paymentForm.vat_rate"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Added on top of the price, and carried to the invoice.</p>
                                        <p v-if="paymentForm.errors.vat_rate" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.vat_rate }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Cost</label>
                                        <input
                                            v-model="paymentForm.cost_amount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            :readonly="isPricingLocked"
                                            class="w-full rounded-2xl border px-4 py-2.5 text-sm"
                                            :class="isPricingLocked
                                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                                : 'border-gray-200 bg-white text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500'"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">What we pay the airline or agent.</p>
                                        <p v-if="paymentForm.errors.cost_amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.cost_amount }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payable</label>
                                        <input
                                            :value="money(previousDueAmount)"
                                            type="text"
                                            readonly
                                            class="w-full cursor-not-allowed rounded-2xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-600"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Remaining due before this payment.</p>
                                        <p v-if="nothingCollectable" class="mt-1 text-xs text-red-600">
                                            {{ nothingCollectableReason }}
                                        </p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Pay</label>
                                        <input
                                            v-model="paymentForm.amount"
                                            :disabled="collectionBlocked"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">Type the amount the customer is paying now. Leave it 0 to save the price only — the full amount stays due.</p>
                                        <p v-if="paymentForm.errors.amount" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.amount }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Method</label>
                                        <select
                                            v-model="paymentForm.payment_method"
                                            :disabled="collectionBlocked"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        >
                                            <option value="">Select method</option>
                                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ method }}</option>
                                        </select>
                                        <p v-if="paymentForm.errors.payment_method" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_method }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Payment Date</label>
                                        <input
                                            v-model="paymentForm.payment_date"
                                            :disabled="collectionBlocked"
                                            type="date"
                                            class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                        <p v-if="paymentForm.errors.payment_date" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.payment_date }}</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">VAT Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-800">{{ money(liveVatAmount) }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">{{ Number(liveVatRate) || 0 }}% of the price</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Amount With VAT</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-900">{{ money(liveTotalWithVat) }}</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Paid Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-emerald-700">{{ money(livePaidAmount) }}</p>
                                        <p v-if="Number(paymentForm.amount || 0) > 0" class="mt-0.5 text-[11px] text-gray-400">incl. this payment {{ money(paymentForm.amount) }}</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Due After This Payment</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-amber-700">{{ money(liveDueAmount) }}</p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Amount</p>
                                        <p class="amount-text mt-1 text-xs font-bold text-gray-800">{{ money(liveNetTotal) }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">Before VAT</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Notes</label>
                                    <textarea
                                        v-model="paymentForm.notes"
                                            :disabled="collectionBlocked"
                                        rows="3"
                                        class="w-full resize-none rounded-2xl border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        placeholder="Optional notes about this collection..."
                                    />
                                    <p v-if="paymentForm.errors.notes" class="mt-1 text-xs text-red-500">{{ paymentForm.errors.notes }}</p>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="paymentForm.processing || collectionBlocked || (isPricingLocked && !hasPayment)"
                                    class="inline-flex items-center gap-2 rounded-full bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e40af] disabled:opacity-60"
                                >
                                    <font-awesome-icon v-if="paymentForm.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                                    {{ hasPayment || isPricingLocked ? 'Record Payment' : 'Save Price (No Payment)' }}
                                </button>
                            </template>
                        </form>
                    </div>
                </section>
            </div>

            <section v-if="selectedTicket" class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Payment History</h2>
                        <p class="text-sm text-gray-500">Each collection shows previous due, received amount, and remaining due.</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                        {{ selectedTicket.payment_history?.length || 0 }} collection(s)
                    </span>
                </div>

                <div v-if="!selectedTicket.payment_history?.length" class="rounded-2xl border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-400">
                    No payment collection recorded yet.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <th class="px-4 py-3">Collection</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Previous Due</th>
                                <th class="px-4 py-3">Collected</th>
                                <th class="px-4 py-3">Remaining Due</th>
                                <th class="px-4 py-3">Method</th>
                                <th class="px-4 py-3">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="payment in selectedTicket.payment_history" :key="payment.id" class="hover:bg-gray-50/60">
                                <td class="px-4 py-3 font-semibold text-gray-900">{{ payment.sequence }}th Due Collection</td>
                                <td class="px-4 py-3 text-gray-600">{{ formatDate(payment.payment_date) }}</td>
                                <td class="amount-text px-4 py-3 font-semibold text-amber-700">{{ money(payment.previous_due) }}</td>
                                <td class="amount-text px-4 py-3 font-semibold text-emerald-700">{{ money(payment.amount) }}</td>
                                <td class="amount-text px-4 py-3 font-semibold text-blue-700">{{ money(payment.remaining_due) }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ payment.payment_method || '—' }}</td>
                                <td class="px-4 py-3 text-gray-500">{{ payment.notes || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';
import { paymentStatus } from '@/Composables/paymentStatus';

const props = defineProps({
    tickets: Array,
    selectedTicket: Object,
    selectedTicketId: Number,
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const search = ref('');
const showTicketDropdown = ref(false);
const ticketDropdownRef = ref(null);
const ticketSearchRef = ref(null);

const paymentMethods = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket', 'Upay', 'Card', 'Other'];

const selectedTicketId = computed(() => props.selectedTicketId ?? props.selectedTicket?.id ?? null);
const round2 = (value) => Math.round((Number(value) || 0) * 100) / 100;

/** Price before VAT: typed here until invoiced, then the ticket's own. */
const liveNetTotal = computed(() => {
    if (!props.selectedTicket) return 0;

    return round2(isPricingLocked.value
        ? props.selectedTicket.fare_amount
        : paymentForm.total_amount);
});

const liveVatRate = computed(() => isPricingLocked.value
    ? Number(props.selectedTicket?.vat_rate || 0)
    : Number(paymentForm.vat_rate || 0));

const liveVatAmount = computed(() => round2(liveNetTotal.value * liveVatRate.value / 100));

/** What the customer owes in full. Once invoiced, the invoice's own total. */
const liveTotalWithVat = computed(() => {
    const invoiced = props.selectedTicket?.invoiced_amount;

    return invoiced !== null && invoiced !== undefined
        ? round2(invoiced)
        : round2(liveNetTotal.value + liveVatAmount.value);
});

const previousDueAmount = computed(() => {
    if (!props.selectedTicket) return 0;

    const paid = Number(props.selectedTicket.paid_amount || 0);
    return Math.max(0, round2(liveTotalWithVat.value - paid));
});

/**
 * A ticket can be invoiced yet owe nothing — the invoice bills zero for it, or
 * a credit note gave it back. Say which, instead of showing a bare 0.00.
 */
const nothingCollectable = computed(() => Boolean(props.selectedTicket)
    && isPricingLocked.value
    && previousDueAmount.value <= 0
    && Number(props.selectedTicket?.paid_amount || 0) <= 0
    && liveNetTotal.value > 0);

/**
 * A ticket only owes something once a price exists — typed here, or set by an
 * invoice. Until then its due is 0 simply because nobody has priced it yet, and
 * that must not be mistaken for "already settled".
 */
const isPriced = computed(() => isPricingLocked.value
    || liveTotalWithVat.value > 0
    || Number(props.selectedTicket?.paid_amount || 0) > 0
    || Number(props.selectedTicket?.credited_amount || 0) > 0);

/** A refunded, zero-billed or settled ticket cannot take money, so the form closes. */
const collectionBlocked = computed(() => Boolean(props.selectedTicket)
    && isPriced.value
    && previousDueAmount.value <= 0);

const collectionBlockedTitle = computed(() => {
    if (Number(props.selectedTicket?.credited_amount || 0) > 0) return 'Refunded — no payment can be taken';
    if (nothingCollectable.value) return 'Nothing to collect on this ticket';

    return 'This ticket is fully paid';
});

const collectionBlockedReason = computed(() => {
    const ticket = props.selectedTicket;
    const invoiceNo = ticket?.invoice_no ? `Invoice ${ticket.invoice_no}` : 'The invoice';

    if (Number(ticket?.credited_amount || 0) > 0) {
        return `${invoiceNo} was credited back to the customer, so this ticket owes nothing. Raise a new invoice if it is being sold again.`;
    }

    if (nothingCollectable.value) return nothingCollectableReason.value;

    return 'The full amount has already been collected.';
});

const nothingCollectableReason = computed(() => {
    const ticket = props.selectedTicket;
    const invoiceNo = ticket?.invoice_no ? `Invoice ${ticket.invoice_no}` : 'The invoice';

    if (Number(ticket?.credited_amount || 0) > 0) {
        return `${invoiceNo} has been credited back, so nothing is owed on this ticket.`;
    }

    return `${invoiceNo} bills nothing for this ticket. Open the invoice and set its amount to collect against it.`;
});

const ticketPaymentStatus = computed(() => paymentStatus({
    due: previousDueAmount.value,
    paid: Number(props.selectedTicket?.paid_amount || 0),
    refunded: Number(props.selectedTicket?.credited_amount || 0) > 0,
    priced: isPriced.value,
}));

/** Pay left at 0 saves the price only; the full amount stays due. */
const hasPayment = computed(() => Number(paymentForm.amount || 0) > 0);

/** Saved payment state of a ticket in the search list. */
function listPaymentStatus(ticket) {
    const paid = Number(ticket.paid_amount || 0);
    const credited = Number(ticket.credited_amount || 0);

    return paymentStatus({
        due: Number(ticket.due_amount || 0),
        paid,
        refunded: credited > 0,
        priced: ticket.is_invoiced || Number(ticket.payable_amount || 0) > 0 || paid > 0 || credited > 0,
    });
}

const livePaidAmount = computed(() => round2(Number(props.selectedTicket?.paid_amount || 0) + Number(paymentForm.amount || 0)));

const invoiceDiscount = computed(() => Number(props.selectedTicket?.discount_amount || 0));

const liveDueAmount = computed(() => {
    const previousDue = previousDueAmount.value;
    const currentPayment = Number(paymentForm.amount || 0);
    return Math.max(0, previousDue - currentPayment);
});

const filteredTickets = computed(() => {
    const query = (search.value || '').trim().toLowerCase();
    if (!query) return props.tickets || [];

    return (props.tickets || []).filter((ticket) => {
        return [
            ticket.passenger_name,
            ticket.passenger_phone,
            ticket.passenger_email,
            ticket.pnr,
            ticket.ticket_number,
            ticket.flight_number,
        ].some((value) => (value || '').toLowerCase().includes(query));
    });
});

/** Once invoiced, the invoice decides the price; before that it is set here. */
const isPricingLocked = computed(() => props.selectedTicket?.invoiced_amount != null);

const paymentForm = useForm({
    airline_ticket_id: props.selectedTicket?.id ?? '',
    total_amount: props.selectedTicket?.total_amount ?? '',
    cost_amount: props.selectedTicket?.cost_amount ?? 0,
    vat_rate: '',
    amount: '',
    payment_method: 'Cash',
    payment_date: new Date().toISOString().split('T')[0],
    notes: '',
});

watch(
    () => props.selectedTicket,
    (ticket) => {
        paymentForm.airline_ticket_id = ticket?.id ?? '';
        paymentForm.total_amount = Number(ticket?.fare_amount) > 0 ? ticket.fare_amount : '';
        paymentForm.cost_amount = Number(ticket?.cost_amount) > 0 ? ticket.cost_amount : '';
        paymentForm.vat_rate = Number(ticket?.vat_rate) > 0 ? ticket.vat_rate : '';
        // Left empty on purpose: staff type what the customer actually pays.
        paymentForm.amount = '';
        paymentForm.payment_method = 'Cash';
        paymentForm.notes = '';
    },
    { immediate: true }
);

watch(
    () => props.selectedTicketId,
    () => {
        if (props.selectedTicket) {
            search.value = props.selectedTicket.passenger_name || '';
        }
    },
    { immediate: true }
);

function selectTicket(ticketId) {
    showTicketDropdown.value = false;
    router.get('/airline-tickets/payments', { ticket_id: ticketId }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function submitPayment() {
    paymentForm.post('/airline-tickets/payments', {
        preserveScroll: true,
    });
}

function money(value) {
    return `${new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value || 0))}`;
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function handleOutsideClick(event) {
    if (ticketDropdownRef.value && !ticketDropdownRef.value.contains(event.target)) {
        showTicketDropdown.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleOutsideClick);
});
</script>
