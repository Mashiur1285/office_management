<template>
    <Head title="Create Invoice" />

    <div class="space-y-6">
        <div
            v-if="toastVisible"
            class="fixed right-6 top-6 z-50 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg"
        >
            {{ toastMessage }}
        </div>
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Create Invoice</h1>
                <p class="text-sm text-gray-600">Generate a client invoice with payment details.</p>
            </div>
            <Link
                :href="route('invoices.index')"
                class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm"
            >
                Back to list
            </Link>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div
                v-if="Object.keys(form.errors).length"
                class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800"
            >
                <p class="font-bold">This invoice could not be saved:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li v-for="(message, key) in form.errors" :key="key">{{ message }}</li>
                </ul>
            </div>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Invoice Info</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <FormGroup label="Invoice Date" :error="form.errors.invoice_date">
                        <input
                            v-model="form.invoice_date"
                            type="date"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup v-if="!billsBookings" label="Payment Method" :error="form.errors.payment_method">
                        <select
                            v-model="form.payment_method"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                        >
                            <option value="" disabled>Select method</option>
                            <option value="Cash">Cash</option>
                            <option value="Bank">Bank</option>
                            <option value="Mobile">Mobile</option>
                        </select>
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Client Info</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <FormGroup label="Client Name" :error="form.errors.client_id">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 min-w-0">
                                <SearchableSelect
                                    v-model="form.client_id"
                                    :options="clientList"
                                    placeholder="Select client"
                                    @change="handleClientChange"
                                />
                            </div>
                            <button
                                type="button"
                                @click="openClientModal"
                                title="Add new client"
                                class="flex-shrink-0 flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition"
                            >
                                <font-awesome-icon icon="plus" class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </FormGroup>
                    <FormGroup label="Organization Name" :error="form.errors.organization_name">
                        <input
                            v-model="form.organization_name"
                            list="invoice-org-list"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Select or type organization"
                        />
                        <datalist id="invoice-org-list">
                            <option v-for="org in orgList" :key="org" :value="org" />
                        </datalist>
                    </FormGroup>
                    <FormGroup label="Passport Number">
                        <input
                            v-model="form.client_passport"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Mobile Number">
                        <input
                            v-model="form.client_mobile"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Agent Name">
                        <div class="flex items-center gap-2">
                            <input
                                v-model="form.client_agent"
                                list="invoice-agent-list"
                                class="flex-1 min-w-0 rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                placeholder="Select or type agent"
                            />
                            <datalist id="invoice-agent-list">
                                <option v-for="agent in agentList" :key="agent.id" :value="agent.name" />
                            </datalist>
                            <button
                                type="button"
                                @click="openAgentModal"
                                title="Add new agent"
                                class="flex-shrink-0 flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition"
                            >
                                <font-awesome-icon icon="plus" class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </FormGroup>
                    <FormGroup label="Client Email" :error="form.errors.client_email">
                        <input
                            v-model="form.client_email"
                            type="email"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Client email"
                        />
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Notes</h2>
                <div class="grid gap-4 md:grid-cols-2">


                </div>
                <div class="mt-4">
                    <FormGroup label="Description (Optional)" :error="form.errors.description">
                        <textarea
                            v-model="form.description"
                            rows="5"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                            placeholder="Service details or notes"
                        ></textarea>
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Invoice Items</h2>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800"
                        @click="addItem"
                    >
                        <font-awesome-icon icon="circle-plus" />
                        Add Row
                    </button>
                </div>
                <!-- Bookings this client already holds -->
                <p v-if="servicesLoading" class="mb-4 text-sm text-gray-500">Looking up this client's bookings…</p>
                <p v-else-if="servicesError" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ servicesError }}</p>

                <div v-else-if="clientServices.length" class="mb-5 rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-sky-900">
                                {{ clientServices.length }} booking{{ clientServices.length > 1 ? 's' : '' }} on this client
                            </p>
                            <p class="text-xs text-sky-700 mt-0.5">
                                <span class="amount-text">{{ money(servicesTotal) }}</span> total · <span class="amount-text">{{ money(servicesPaid) }}</span> already paid
                            </p>
                        </div>
                        <button
                            v-if="billableServices.length"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700"
                            @click="applyClientServices"
                        >
                            <font-awesome-icon icon="circle-plus" />
                            {{ servicesApplied ? 'Re-apply' : 'Add' }} {{ billableServices.length }} to invoice
                        </button>
                        <span v-else class="text-xs font-semibold text-amber-700">Every booking is already on an invoice</span>
                    </div>

                    <ul class="mt-3 space-y-1.5 border-t border-sky-100 pt-3">
                        <li
                            v-for="service in clientServices"
                            :key="`${service.key}-${service.id}`"
                            class="flex flex-wrap items-center gap-2 text-xs text-sky-900"
                        >
                            <font-awesome-icon :icon="service.icon" class="w-3 h-3 text-sky-500" />
                            <span class="font-semibold">{{ service.category_label }}</span>
                            <span class="text-sky-700">{{ service.name }}</span>
                            <span v-if="service.booking_ref" class="text-sky-500">{{ service.booking_ref }}</span>
                            <span class="amount-text ml-auto font-semibold">{{ money(service.total_amount) }}</span>
                            <span
                                v-if="service.is_settled"
                                class="rounded-md border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                title="Already fully paid"
                            >
                                Paid
                            </span>
                            <span
                                v-if="service.is_invoiced"
                                class="rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700"
                                :title="`Already billed on ${service.invoices.map(i => i.invoice_no).join(', ')}`"
                            >
                                Invoiced {{ service.invoices.map(i => i.invoice_no).filter(Boolean).join(', ') }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="overflow-x-auto">
                    <p v-if="form.errors.items" class="mb-3 text-sm text-red-600">{{ form.errors.items }}</p>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                            <tr>
                                <th class="px-3 py-2">SL</th>
                                <th class="px-3 py-2">Service Description</th>
                                <th class="px-3 py-2">Cost Head</th>
                                <th class="px-3 py-2">Qty</th>
                                <th class="px-3 py-2">Unit Price</th>
                                <th class="px-3 py-2">Discount</th>
                                <th class="px-3 py-2">VAT %</th>
                                <th class="px-3 py-2 text-right">VAT Amt</th>
                                <th class="px-3 py-2 text-right">Total Amount With VAT</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in form.items" :key="index" class="border-b">
                                <td class="px-3 py-2 font-semibold text-gray-700">{{ index + 1 }}</td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.service_description"
                                        class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        placeholder="Service description"
                                    />
                                    <p v-if="form.errors[`items.${index}.service_description`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.service_description`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <select
                                        v-model="item.subcategory"
                                        class="w-44 rounded-xl border border-gray-200 px-2 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                    >
                                        <option value="">— Select head —</option>
                                        <optgroup v-for="group in headGroups" :key="group.label" :label="group.label">
                                            <option v-for="head in group.heads" :key="head.id" :value="head.name">
                                                {{ head.name }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <p class="mt-1 text-[11px] text-gray-500">Where this line's income is recorded.</p>
                                    <p v-if="form.errors[`items.${index}.subcategory`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.subcategory`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.quantity"
                                        type="number"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        placeholder="1"
                                    />
                                    <p v-if="form.errors[`items.${index}.quantity`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.quantity`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.unit_price"
                                        type="number"
                                        min="0"
                                        step="1"
                                        inputmode="numeric"
                                        :readonly="isFromBooking(item)"
                                        :title="isFromBooking(item) ? 'Set on the booking\u2019s payment page' : ''"
                                        class="w-full rounded-xl border px-3 py-2 text-sm transition-all"
                                        :class="isFromBooking(item)
                                            ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                            : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                                        placeholder="0.00"
                                    />
                                    <p v-if="isFromBooking(item)" class="mt-1 text-[11px] text-amber-700">
                                        From the booking
                                    </p>
                                    <p v-if="form.errors[`items.${index}.unit_price`]" class="mt-1 text-xs text-red-600">
                                        {{ form.errors[`items.${index}.unit_price`] }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <select
                                            v-model="item.discount_type"
                                            class="w-24 rounded-xl border border-gray-200 px-2 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                        >
                                            <option value="percent">%</option>
                                            <option value="amount"></option>
                                        </select>
                                        <input
                                            v-model="item.discount_value"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        <span class="amount-text">{{ money(itemCalculations[index].discountAmount) }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.vat_rate"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :readonly="isFromBooking(item)"
                                        :title="isFromBooking(item) ? 'Set on the booking\u2019s payment page' : ''"
                                        class="w-full rounded-xl border px-3 py-2 text-sm transition-all"
                                        :class="isFromBooking(item)
                                            ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-500'
                                            : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                                        placeholder="0"
                                    />
                                </td>
                                <td class="px-3 py-2 text-right text-gray-700">
                                    <span class="amount-text">{{ money(itemCalculations[index].vatAmount) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right font-semibold text-gray-900">
                                    <span class="amount-text">{{ money(itemCalculations[index].lineTotal) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        class="text-red-600 hover:text-red-700"
                                        @click="removeItem(index)"
                                        v-if="form.items.length > 1"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Payment Summary</h2>
                <div class="grid gap-4 md:grid-cols-3">
                    <FormGroup label="Subtotal">
                        <input
                            :value="money(subtotal)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Discount Total">
                        <input
                            :value="money(discountTotal)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="VAT Amount">
                        <input
                            :value="money(vatAmount)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup label="Total Amount">
                        <input
                            :value="money(totalAmount)"
                            readonly
                            class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-900 font-semibold"
                        />
                    </FormGroup>
                    <FormGroup
                        label="Paid Amount"
                        :error="form.errors.paid_amount"
                        labelClass="text-sm font-semibold text-blue-700"
                    >
                        <input
                            v-model="form.paid_amount"
                            type="number"
                            min="0"
                            step="0.01"
                            :readonly="billsBookings"
                            :title="billsBookings ? 'Collected on the booking payment pages' : ''"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm transition-all"
                            :class="billsBookings
                                ? 'cursor-not-allowed border-gray-100 bg-gray-50 text-gray-700'
                                : 'border-gray-200 focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]'"
                            placeholder="0.00"
                        />
                        <p v-if="billsBookings" class="mt-1 text-xs text-amber-700">
                            Already collected on the bookings. Money is taken on each booking's payment page, not here.
                        </p>
                    </FormGroup>
                    <FormGroup label="Due Amount">
                        <input
                            :value="money(dueAmount)"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                    <FormGroup v-if="!billsBookings" label="Payment Date" :error="form.errors.payment_date">
                        <input
                            v-model="form.payment_date"
                            type="date"
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                        />
                    </FormGroup>
                    <FormGroup label="Status">
                        <input
                            :value="paymentStatusLabel"
                            readonly
                            class="w-full rounded-xl border border-gray-100 bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
                        />
                    </FormGroup>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Terms & Conditions</h2>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" value="default" v-model="form.terms_type" />
                        Default
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" value="custom" v-model="form.terms_type" />
                        Custom
                    </label>
                </div>
                <textarea
                    v-model="form.terms_text"
                    rows="6"
                    class="mt-4 w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm transition-all focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8]"
                    :readonly="form.terms_type === 'default'"
                ></textarea>
                <p v-if="form.errors.terms_text" class="mt-2 text-sm text-red-600">
                    {{ form.errors.terms_text }}
                </p>
            </section>

            <div class="flex items-center justify-end gap-3">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-full bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#154130] transition-colors shadow-sm"
                    :disabled="form.processing"
                >
                    <span v-if="!form.processing">Save & Generate PDF</span>
                    <span v-else>Saving...</span>
                </button>
            </div>
        </form>

        <!-- Quick-create Client Modal -->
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
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Organization</label>
                            <input v-model="clientModal.fields.organization_name" list="invoice-org-list" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="Organization name" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Agent</label>
                            <select v-model="clientModal.fields.agent_id" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm">
                                <option :value="null">— No agent —</option>
                                <option v-for="agent in agentList" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="closeClientModal" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                        <button type="button" @click="submitClientModal" :disabled="clientModal.processing" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
                            <font-awesome-icon v-if="clientModal.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                            {{ clientModal.processing ? 'Saving...' : 'Save Client' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Quick-create Agent Modal -->
        <Teleport to="body">
            <div v-if="agentModal.open" class="fixed inset-0 z-[60] flex items-center justify-center p-4" @click.self="closeAgentModal">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>
                <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="mb-5 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-gray-900">Add New Agent</h3>
                        <button type="button" @click="closeAgentModal" class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <font-awesome-icon icon="xmark" class="h-4 w-4" />
                        </button>
                    </div>

                    <p v-if="agentModal.error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{{ agentModal.error }}</p>

                    <div class="space-y-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Agent Name <span class="text-red-500">*</span></label>
                            <input v-model="agentModal.fields.name" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="Agent full name" />
                            <p v-if="agentModal.errors.name" class="mt-1 text-xs text-red-600">{{ agentModal.errors.name[0] }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Mobile</label>
                            <input v-model="agentModal.fields.mobile" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm" placeholder="+880..." />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="closeAgentModal" class="rounded-full border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                        <button type="button" @click="submitAgentModal" :disabled="agentModal.processing" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
                            <font-awesome-icon v-if="agentModal.processing" icon="spinner" class="h-3.5 w-3.5 animate-spin" />
                            {{ agentModal.processing ? 'Saving...' : 'Save Agent' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { computed, defineComponent, h, reactive, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
    clients: Array,
    agents: { type: Array, default: () => [] },
    organizations: { type: Array, default: () => [] },
    subcategories: Array,
    defaultTerms: String,
    today: String,
});

// Local reactive copies so newly created records appear immediately in dropdowns.
const clientList = ref([...(props.clients ?? [])]);
const agentList = ref([...(props.agents ?? [])]);
const orgList = ref([...(props.organizations ?? [])]);

const form = useForm({
    invoice_date: props.today || new Date().toISOString().split('T')[0],
    client_id: '',
    organization_name: '',
    client_passport: '',
    client_mobile: '',
    client_agent: '',
    client_email: '',
    service_category: 'travel_tourism',
    service_type: '',
    description: '',
    terms_type: 'default',
    terms_text: props.defaultTerms,
    paid_amount: '',
    payment_date: '',
    payment_method: '',
    items: [
        {
            source_type: null,
            source_id: null,
            service_description: '',
            quantity: '1',
            unit_price: '',
            discount_type: 'percent',
            discount_value: '',
            vat_rate: '',
            subcategory: '',
        },
    ],
});

const serviceLabels = {
    travel_tourism: 'Travel and Tourism',
    manpower_exporting: 'Manpower Exporting',
    student_package: 'Student Package',
    other_income: 'Other Income',
};

/** Every income head, grouped by the service it belongs to. */
const headGroups = computed(() => Object.entries(serviceLabels)
    .map(([category, label]) => ({
        label,
        heads: (props.subcategories || []).filter(head => head.category === category),
    }))
    .filter(group => group.heads.length));

/**
 * A line billing a booking shows the booking's money and cannot change it —
 * the price is set on that booking's payment page, so the two never disagree.
 */
/**
 * An invoice that bills bookings never takes money itself: it is collected on
 * each booking's payment page, and shown here.
 */
const billsBookings = computed(() => form.items.some(item => item.source_type && item.source_id));

const isFromBooking = (item) => Boolean(item?.source_type && item?.source_id);

const itemCalculations = computed(() => {
    return form.items.map(item => {
        const qty = parseFloat(item.quantity) || 0;
        const price = parseFloat(item.unit_price) || 0;
        const baseAmount = qty * price;
        const discountValue = parseFloat(item.discount_value) || 0;
        const discountAmount = item.discount_type === 'amount'
            ? discountValue
            : (baseAmount * discountValue) / 100;
        const safeDiscount = Math.min(baseAmount, Math.max(0, discountAmount));
        const taxable = Math.max(0, baseAmount - safeDiscount);
        const vatRate = parseFloat(item.vat_rate) || 0;
        const vatAmount = (taxable * vatRate) / 100;
        const lineTotal = taxable + vatAmount;

        return {
            baseAmount,
            discountAmount: safeDiscount,
            vatAmount,
            lineTotal,
        };
    });
});

const subtotal = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.baseAmount, 0);
});

const discountTotal = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.discountAmount, 0);
});

const vatAmount = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.vatAmount, 0);
});

const totalAmount = computed(() => {
    return itemCalculations.value.reduce((sum, item) => sum + item.lineTotal, 0);
});

const paidAmount = computed(() => parseFloat(form.paid_amount) || 0);
const dueAmount = computed(() => Math.max(0, totalAmount.value - paidAmount.value));

const paymentStatusLabel = computed(() => {
    if (paidAmount.value <= 0) return 'Unpaid';
    if (dueAmount.value <= 0) return 'Paid';
    return 'Partial';
});

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const showToast = (message) => {
    toastMessage.value = message;
    toastVisible.value = true;
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 3000);
};

const handleClientChange = () => {
    const client = clientList.value.find(item => item.id === form.client_id);
    if (!client) return;
    form.organization_name = client.organization_name || '';
    form.client_email = client.email || '';
    form.client_mobile = client.mobile || '';
    form.client_passport = client.passport_number || '';
    form.client_agent = client.agent_name || '';

    loadClientServices();
};

// ---- The client's existing bookings, offered as invoice lines ----
const clientServices = ref([]);
const servicesLoading = ref(false);
const servicesError = ref('');
const servicesApplied = ref(false);

const servicesTotal = computed(() => clientServices.value.reduce((sum, s) => sum + Number(s.total_amount || 0), 0));
const servicesPaid = computed(() => clientServices.value.reduce((sum, s) => sum + Number(s.paid_amount || 0), 0));

/** Bookings no invoice bills yet — the ones safe to add without double-billing. */
const billableServices = computed(() => clientServices.value.filter(service => !service.is_invoiced));

/** True while the operator has not typed anything into the lines yet. */
const itemsAreUntouched = computed(() => form.items.every(
    item => !item.service_description?.trim() && !String(item.unit_price ?? '').trim()
));

const loadClientServices = async () => {
    clientServices.value = [];
    servicesApplied.value = false;
    servicesError.value = '';

    if (!form.client_id) return;

    servicesLoading.value = true;

    try {
        const { data } = await axios.get(route('invoices.client-services', form.client_id));
        clientServices.value = data.services ?? [];

        // Only fill on its own while there is nothing to overwrite.
        if (billableServices.value.length && itemsAreUntouched.value) {
            applyClientServices();
        }
    } catch (e) {
        servicesError.value = 'Could not load this client\'s bookings. Add the lines by hand, or try again.';
    } finally {
        servicesLoading.value = false;
    }
};

const applyClientServices = () => {
    if (!billableServices.value.length) return;

    form.items = billableServices.value.map(service => ({
        source_type: service.source_type,
        source_id: service.source_id,
        service_description: service.description,
        // The module this booking came from decides where its income lands.
        subcategory: service.income_head ?? '',
        quantity: '1',
        unit_price: String(service.unit_price ?? service.total_amount ?? 0),
        discount_type: 'percent',
        discount_value: '',
        vat_rate: Number(service.vat_rate) > 0 ? String(service.vat_rate) : '',
    }));

    const paid = billableServices.value.reduce((sum, s) => sum + Number(s.paid_amount || 0), 0);
    form.paid_amount = paid > 0 ? String(paid.toFixed(2)) : '';
    servicesApplied.value = true;
};

// ---- Quick-create Client modal ----
const clientModal = reactive({
    open: false,
    processing: false,
    error: '',
    errors: {},
    fields: { name: '', passport_number: '', mobile: '', email: '', organization_name: '', agent_id: null },
});

const openClientModal = () => {
    clientModal.error = '';
    clientModal.errors = {};
    clientModal.fields = { name: '', passport_number: '', mobile: '', email: '', organization_name: '', agent_id: null };
    clientModal.open = true;
};

const closeClientModal = () => {
    clientModal.open = false;
};

const submitClientModal = async () => {
    clientModal.processing = true;
    clientModal.error = '';
    clientModal.errors = {};
    try {
        const { data } = await axios.post(route('clients.quick-store'), clientModal.fields);
        clientList.value.push(data.client);
        if (data.client.organization_name && !orgList.value.includes(data.client.organization_name)) {
            orgList.value.push(data.client.organization_name);
        }
        form.client_id = data.client.id;
        handleClientChange();
        closeClientModal();
    } catch (e) {
        if (e.response?.status === 422) {
            clientModal.errors = e.response.data.errors || {};
            clientModal.error = 'Please correct the highlighted fields.';
        } else {
            clientModal.error = e.response?.data?.message || 'Could not create client. Please try again.';
        }
    } finally {
        clientModal.processing = false;
    }
};

// ---- Quick-create Agent modal ----
const agentModal = reactive({
    open: false,
    processing: false,
    error: '',
    errors: {},
    fields: { name: '', mobile: '' },
});

const openAgentModal = () => {
    agentModal.error = '';
    agentModal.errors = {};
    agentModal.fields = { name: '', mobile: '' };
    agentModal.open = true;
};

const closeAgentModal = () => {
    agentModal.open = false;
};

const submitAgentModal = async () => {
    agentModal.processing = true;
    agentModal.error = '';
    agentModal.errors = {};
    try {
        const { data } = await axios.post(route('agents.quick-store'), agentModal.fields);
        agentList.value.push(data.agent);
        form.client_agent = data.agent.name;
        closeAgentModal();
    } catch (e) {
        if (e.response?.status === 422) {
            agentModal.errors = e.response.data.errors || {};
            agentModal.error = 'Please correct the highlighted fields.';
        } else {
            agentModal.error = e.response?.data?.message || 'Could not create agent. Please try again.';
        }
    } finally {
        agentModal.processing = false;
    }
};

const addItem = () => {
    form.items.push({
        source_type: null,
        source_id: null,
        service_description: '',
        subcategory: '',
        quantity: '1',
        unit_price: '',
        discount_type: 'percent',
        discount_value: '',
        vat_rate: '',
    });
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const submit = () => {
    form.post(route('invoices.store'), {
        onError: (errors) => {
            // Say what actually went wrong. Some checks (a closed accounting
            // period, for one) fail on fields this form never shows, and a
            // generic message leaves the operator with no way forward.
            const messages = Object.values(errors).flat().filter(Boolean);

            if (messages.length) {
                showToast(messages[0]);
            }
        },
    });
};

watch(
    () => form.client_id,
    () => handleClientChange()
);

watch(
    () => form.terms_type,
    (value) => {
        if (value === 'default') {
            form.terms_text = props.defaultTerms;
        }
    }
);

const money = (value) => {
    if (value === null || value === undefined) return '0.00';
    return new Intl.NumberFormat('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
};

const FormGroup = defineComponent({
    name: 'FormGroup',
    props: {
        label: { type: String, default: '' },
        error: { type: String, default: '' },
        hint: { type: String, default: '' },
        labelClass: { type: String, default: '' },
    },
    setup(props, { slots }) {
        const labelClass = props.labelClass || 'text-sm font-medium text-gray-700';
        return () =>
            h(
                'div',
                { class: 'space-y-2', role: 'group' },
                [
                    props.label
                        ? h('label', { class: labelClass }, props.label)
                        : null,
                    slots.default ? slots.default() : null,
                    props.hint ? h('p', { class: 'text-xs text-gray-500' }, props.hint) : null,
                    props.error ? h('p', { class: 'text-xs text-red-600' }, props.error) : null,
                ].filter(Boolean)
            );
    },
});
</script>
