<template>
    <Head title="Operating Expenses" />
    <div class="px-4 py-8 md:px-6 lg:px-8 bg-[#f5f6f8] min-h-screen text-gray-800 font-sans">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="text-[32px] font-bold text-gray-900 tracking-tight leading-none mb-2">{{ categoryName }}</h1>
                <p class="text-sm text-gray-500">Operating Expenses - {{ period.name }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <AccountingDateFilter :period="period" :periods="periods" :date-range="dateRange" />
                        <a :href="route('accounting.operating-expenses.report', { category: category, start_date: dateRange.start_date, end_date: dateRange.end_date })" class="border border-gray-200 text-gray-700 bg-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-gray-50 transition shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-file-excel text-blue-600"></i>
                            Excel
                        </a>
                        <a :href="route('accounting.operating-expenses.report', { category: category, type: 'pdf', start_date: dateRange.start_date, end_date: dateRange.end_date })" class="border border-gray-200 text-gray-700 bg-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-gray-50 transition shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-file-pdf text-red-600"></i>
                            PDF
                        </a>
                        <button @click="showAddModal = true" class="bg-[#1d4ed8] text-white px-5 py-2.5 rounded-full text-sm font-bold hover:bg-[#1e40af] transition-colors shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i> Add Entry
                        </button>
                    </div>
                </div>

            <!-- Total Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
                <div class="bg-white rounded-[24px] shadow-[0_2px_12px_rgba(30,91,67,0.1)] border-2 border-gray-100 p-6 flex flex-col justify-center">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-gray-500 mb-2">Total Amount</p>
                    <p class="amount-text text-[32px] font-bold text-[#1d4ed8] leading-none">{{ money(totalAmount) }}</p>
                </div>
                <div class="bg-white rounded-[24px] shadow-[0_2px_12px_rgba(0,0,0,0.02)] border border-gray-100 p-6 flex flex-col justify-center">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-gray-500 mb-2">Total VAT</p>
                    <p class="amount-text text-[28px] font-bold text-red-600 leading-none">{{ money(totalVat) }}</p>
                </div>
                <div class="bg-white rounded-[24px] shadow-[0_2px_12px_rgba(0,0,0,0.02)] border border-gray-100 p-6 flex flex-col justify-center">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-gray-500 mb-2">Total Tax</p>
                    <p class="amount-text text-[28px] font-bold text-orange-600 leading-none">{{ money(totalTax) }}</p>
                </div>
                <div class="bg-blue-50 border border-blue-100 rounded-[24px] shadow-[0_4px_12px_rgba(37,99,235,0.08)] p-6 flex flex-col justify-center transform scale-105">
                    <p class="text-[12px] uppercase tracking-wider font-bold text-blue-700 mb-2">Total with VAT &amp; Tax</p>
                    <p class="amount-text text-[34px] font-bold leading-none">{{ money(totalWithVatTax) }}</p>
                </div>
            </div>

            <!-- Expense Breakdown Panel -->
            <div class="bg-white rounded-[24px] shadow-[0_2px_12px_rgba(0,0,0,0.02)] border border-gray-100 p-6 mb-6">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100">
                    <h3 class="text-[18px] font-bold text-gray-900">{{ categoryName }} - Expense Breakdown</h3>
                </div>

                <!-- Table Header -->
                <div class="mb-2">
                    <div class="grid grid-cols-12 gap-4 px-4 py-3 bg-gray-50/50 rounded-xl font-bold text-[11px] text-gray-400 uppercase tracking-wider">
                        <div class="col-span-4">Cost Head</div>
                        <div class="col-span-2 text-right">Amount</div>
                        <div class="col-span-2 text-right">VAT</div>
                        <div class="col-span-2 text-right">Tax</div>
                        <div class="col-span-2 text-right">Total</div>
                    </div>
                </div>

                <!-- Subcategory List -->
                <ul class="space-y-1">
                    <li v-for="(subcategory, index) in subcategories" :key="subcategory.id" class="group hover:bg-gray-50 rounded-xl transition-colors cursor-pointer border border-transparent hover:border-gray-100">
                        <div class="grid grid-cols-12 gap-4 items-center px-4 py-3">
                            <button @click="filterBySubcategory(subcategory.name)" class="col-span-4 text-sm text-gray-700 hover:text-[#1d4ed8] font-medium text-left flex items-center gap-3">
                                <span class="w-6 h-6 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center text-[10px] font-bold">{{ String.fromCharCode(65 + index) }}</span>
                                <span>{{ subcategory.name }}</span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider bg-gray-100 px-2 py-0.5 rounded-full ml-2">VAT: {{ subcategory.vat_rate }}%</span>
                            </button>
                            <div class="col-span-2 text-right">
                                <span class="amount-text font-bold text-[#1d4ed8]">{{ money(getBreakdown(subcategory.name).amount) }}</span>
                            </div>
                            <div class="col-span-2 text-right">
                                <span class="amount-text font-bold text-red-500">{{ money(getBreakdown(subcategory.name).vat_amount) }}</span>
                            </div>
                            <div class="col-span-2 text-right">
                                <span class="amount-text font-bold text-orange-500">{{ money(getBreakdown(subcategory.name).tax_amount) }}</span>
                            </div>
                            <div class="col-span-2 text-right flex items-center justify-end gap-3">
                                <span class="amount-text font-bold text-gray-900">{{ money(getBreakdown(subcategory.name).total) }}</span>
                                <button @click="quickAdd(subcategory.name)" class="w-7 h-7 rounded-full flex items-center justify-center text-[#1d4ed8] bg-[#1d4ed8]/5 hover:bg-[#1d4ed8]/10 opacity-0 group-hover:opacity-100 transition-all focus:opacity-100" title="Quick Add">
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>

                <!-- Total Row -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="grid grid-cols-12 gap-4 items-center px-4">
                        <div class="col-span-4">
                            <span class="text-[11px] uppercase tracking-wider font-bold text-gray-500">Total {{ categoryName }}:</span>
                        </div>
                        <div class="col-span-2 text-right">
                            <span class="amount-text text-[18px] font-bold text-[#1d4ed8]">{{ money(totalAmount) }}</span>
                        </div>
                        <div class="col-span-2 text-right">
                            <span class="amount-text text-[18px] font-bold text-red-600">{{ money(totalVat) }}</span>
                        </div>
                        <div class="col-span-2 text-right">
                            <span class="amount-text text-[18px] font-bold text-orange-600">{{ money(totalTax) }}</span>
                        </div>
                        <div class="col-span-2 text-right pr-[40px]">
                            <span class="amount-text text-[20px] font-bold text-[#1d4ed8]">{{ money(totalWithVatTax) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Entries Table (Expandable) -->
            <div class="bg-white rounded-[24px] shadow-[0_2px_12px_rgba(0,0,0,0.02)] border border-gray-100 overflow-hidden mb-6 transition-all duration-300 ease-in-out">
                <div class="p-5 border-b border-gray-100 bg-white cursor-pointer hover:bg-gray-50/50 transition-colors" @click="showDetails = !showDetails">
                    <div class="flex items-center justify-between pointer-events-none">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-500">
                                <i :class="['fa-solid fa-chevron-right transition-transform duration-300 text-xs', showDetails ? 'rotate-90' : '']"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 text-sm tracking-wide">{{ showDetails ? 'Hide' : 'Show' }} Detailed Entries</h3>
                                <p class="text-xs text-gray-500 mt-0.5">{{ filteredEntries.length }} {{ filterActive ? 'filtered' : 'total' }} entries</p>
                            </div>
                        </div>
                        <button v-if="filterActive" @click.stop="clearFilter" class="pointer-events-auto bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-colors">
                            Clear Filter
                        </button>
                    </div>
                </div>
                
                <div v-show="showDetails" class="overflow-x-auto border-t border-gray-100">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-gray-50/50 text-[11px] uppercase text-gray-400 font-bold tracking-wider border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-4 whitespace-nowrap">Cost Head</th>
                                <th class="px-6 py-4 whitespace-nowrap">Client/Staff</th>
                                <th class="px-6 py-4 whitespace-nowrap">Description</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">Amount</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">VAT Rate</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">VAT Amount</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">Tax Rate</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">Tax Amount</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">Total</th>
                                <th class="px-6 py-4 whitespace-nowrap">Date</th>
                                <th class="px-6 py-4 whitespace-nowrap text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-if="filteredEntries.length === 0">
                                <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                    {{ filterActive ? 'No entries found for this subcategory.' : 'No operating expense entries yet. Click "Add Entry" to create one.' }}
                                </td>
                            </tr>
                            <tr v-for="entry in filteredEntries" :key="entry.id" class="transition-colors hover:bg-gray-50/50 group">
                                <td class="px-6 py-4 font-semibold text-gray-900">{{ entry.subcategory }}</td>
                                <td class="px-6 py-4">
                                    <template v-if="entry.staff">
                                        <div class="font-medium text-gray-900">{{ entry.staff.name }}</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5" v-if="entry.salary_amount">
                                            Sal: <span class="amount-text">{{ money(entry.salary_amount) }}</span> /
                                            Pd: <span class="amount-text text-[#1d4ed8]">{{ money(entry.paid_amount) }}</span> /
                                            Due: <span class="amount-text text-red-500">{{ money(entry.due_amount) }}</span>
                                        </div>
                                    </template>
                                    <template v-else-if="entry.client">
                                        <div class="font-medium text-gray-900">{{ entry.client.name }}</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">{{ entry.client.phone_number }}</div>
                                    </template>
                                    <span v-else class="inline-flex px-2 py-1 rounded bg-gray-100 text-gray-500 text-[10px] uppercase font-bold tracking-wider">Org Wide</span>
                                </td>
                                <td class="px-6 py-4 text-gray-600 max-w-[200px] truncate" :title="entry.description">{{ entry.description || "—" }}</td>
                                <td class="px-6 py-4 text-right font-medium text-[#1d4ed8]">
                                    <span class="amount-text">{{ money(entry.amount) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right text-gray-500">
                                    {{ entry.vat_rate > 0 ? `${entry.vat_rate}%` : '—' }}
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-red-500">
                                    {{ entry.vat_amount > 0 ? money(entry.vat_amount) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-right text-gray-500">
                                    {{ entry.tax_rate > 0 ? `${entry.tax_rate}%` : '—' }}
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-orange-500">
                                    {{ entry.tax_amount > 0 ? money(entry.tax_amount) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-right font-bold text-gray-900">
                                    <span class="amount-text">{{ money(entry.amount + entry.vat_amount + entry.tax_amount) }}</span>
                                </td>
                                <td class="px-6 py-4 text-gray-500">{{ entry.created_at }}</td>
                                <td class="px-6 py-4 text-right border-l border-transparent group-hover:border-gray-100">
                                    <div class="flex items-center justify-end gap-1.5 transition-opacity">
                                        <button @click="editEntry(entry)" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-amber-500 hover:bg-amber-50 transition" title="Edit entry">
                                            <i class="fa-solid fa-pen-to-square w-3.5 h-3.5"></i>
                                        </button>
                                        <button @click="deleteEntry(entry)" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 transition" title="Delete entry">
                                            <i class="fa-solid fa-trash w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- Add/Edit Modal -->
        <div v-if="showAddModal || editingEntry" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4 sm:p-6">
            <div class="bg-white rounded-[24px] shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden transform transition-all">
                <div class="p-6 border-b border-gray-100 flex-shrink-0 flex items-center justify-between bg-gray-50/50">
                    <h2 class="text-xl font-bold text-gray-900">
                        {{ editingEntry ? 'Edit Operating Expense Entry' : 'Add Operating Expense Entry' }}
                    </h2>
                    <button @click="closeModal" class="w-8 h-8 rounded-full bg-gray-200 text-gray-600 hover:bg-gray-300 flex items-center justify-center transition-colors">
                        <font-awesome-icon icon="xmark" />
                    </button>
                </div>
                <div class="overflow-y-auto flex-1 p-6">
                    <form @submit.prevent="submitForm" class="space-y-5">
                        <div v-if="!isEmployeeCategory">
                            <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Client <span class="text-gray-400 font-medium normal-case">(optional)</span></label>
                            <div class="relative" ref="clientDropdownRef">
                                <input
                                    v-model="clientSearch"
                                    @input="filterClients"
                                    @focus="showClientDropdown = true"
                                    type="text"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="Search by name or phone number..."
                                />
                                <div
                                    v-if="showClientDropdown"
                                    class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-xl shadow-lg max-h-60 overflow-auto py-1"
                                >
                                    <div
                                        v-for="client in filteredClients"
                                        :key="client.id"
                                        @click="selectClient(client)"
                                        class="px-4 py-2 cursor-pointer hover:bg-gray-50 border-b border-gray-50 last:border-0"
                                    >
                                        <div class="font-bold text-sm text-gray-900">{{ client.name }}</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">{{ client.phone_number }}</div>
                                    </div>
                                    <div v-if="filteredClients.length === 0 && clientSearch" class="px-4 py-3 text-sm text-gray-500 italic text-center">
                                        No clients found
                                    </div>
                                </div>
                            </div>
                            <p v-if="form.errors?.client_id" class="text-[11px] text-red-600 font-bold mt-1">{{ form.errors.client_id }}</p>
                        </div>

                        <div v-else>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Staff Member *</label>
                            <select
                                v-model="form.staff_id"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow text-gray-700"
                            >
                                <option value="">Select staff</option>
                                <option v-for="staff in officeStaff" :key="staff.id" :value="staff.id">
                                    {{ staff.name }}
                                </option>
                            </select>
                            <p v-if="form.errors?.staff_id" class="text-[11px] text-red-600 font-bold mt-1">{{ form.errors.staff_id }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Cost Head *</label>
                            <SubcategorySelector
                                v-model="form.subcategory"
                                :subcategories="subcategories"
                                type="operating_expenses"
                                :category="category"
                                label="Cost Head"
                                @update:vatRate="form.vat_rate = $event"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                placeholder="Enter detailed description"
                            ></textarea>
                        </div>

                        <div v-if="isSalarySubcategory" class="grid grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Salary () *</label>
                                <input
                                    v-model.number="form.salary_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="0.00"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Bonus ()</label>
                                <input
                                    v-model.number="form.bonus_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="0.00"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Paid () *</label>
                                <input
                                    v-model.number="form.paid_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="0.00"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Due ()</label>
                                <input
                                    :value="money(form.due_amount || 0)"
                                    readonly
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-lg bg-gray-50 cursor-not-allowed text-gray-500 font-bold"
                                />
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Tax Rate (%)</label>
                                <input
                                    v-model.number="form.tax_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent text-sm transition-shadow"
                                    placeholder="0"
                                />
                            </div>
                        </div>

                        <div v-if="isSalarySubcategory" class="bg-amber-50 rounded-[16px] p-4 border border-amber-100">
                            <div class="flex justify-between items-center pb-2 border-b border-amber-100/50">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Calculated Tax Amount:</span>
                                <span class="amount-text text-sm font-bold text-amber-700">{{ money(calculatedTax) }}</span>
                            </div>
                            <div class="flex justify-between items-center mt-3">
                                <span class="text-[11px] font-bold text-gray-900 uppercase tracking-wider">Total with Tax:</span>
                                <span class="amount-text text-lg font-bold text-[#1d4ed8]">{{ money(totalWithVatTaxPreview) }}</span>
                            </div>
                        </div>

                        <div v-else class="grid grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Amount () *</label>
                                <input
                                    v-model.number="form.amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="0.00"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">VAT Rate (%)</label>
                                <input
                                    v-model.number="form.vat_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1d4ed8] focus:border-transparent text-sm transition-shadow"
                                    placeholder="0"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Tax Rate (%)</label>
                                <input
                                    v-model.number="form.tax_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent text-sm transition-shadow"
                                    placeholder="0"
                                />
                            </div>
                        </div>

                        <div v-if="!isEmployeeCategory && (form.vat_rate > 0 || form.tax_rate > 0)" class="bg-gray-50/50 rounded-[16px] p-4 border border-gray-100 mt-4">
                            <div class="flex justify-between items-center pb-2 border-b border-gray-100">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Calculated VAT Amount:</span>
                                <span class="amount-text text-sm font-bold text-red-600">{{ money(calculatedVat) }}</span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Calculated Tax Amount:</span>
                                <span class="amount-text text-sm font-bold text-orange-600">{{ money(calculatedTax) }}</span>
                            </div>
                            <div class="flex justify-between items-center mt-3">
                                <span class="text-[11px] font-bold text-gray-900 uppercase tracking-wider">Total with VAT &amp; Tax:</span>
                                <span class="amount-text text-lg font-bold text-[#1d4ed8]">{{ money(totalWithVatTaxPreview) }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5 uppercase tracking-wider text-[11px]">Notes</label>
                            <textarea
                                v-model="form.notes"
                                rows="2"
                                placeholder="Additional notes (optional)"
                            ></textarea>
                        </div>
                    </form>
                </div>
                
                <div class="p-5 border-t border-gray-100 bg-gray-50 flex-shrink-0 flex justify-end gap-3 rounded-b-[24px]">
                    <button
                        type="button"
                        @click="closeModal"
                        class="border border-gray-200 text-gray-700 bg-white px-5 py-2.5 rounded-full text-sm font-bold hover:bg-gray-50 transition-colors shadow-sm"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitForm"
                        class="bg-[#1d4ed8] text-white px-6 py-2.5 rounded-full text-sm font-bold hover:bg-[#1e40af] transition-colors shadow-sm"
                    >
                        {{ editingEntry ? 'Update Entry' : 'Add Entry' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import IconButton from '@/Components/Buttons/IconButton.vue';
import SubcategorySelector from '@/Components/SubcategorySelector.vue';
import AccountingDateFilter from '@/Components/AccountingDateFilter.vue';

const props = defineProps({
    category: String,
    categoryName: String,
    period: Object,
    periods: Array,
    dateRange: Object,
    entries: Array,
    totalAmount: Number,
    totalVat: Number,
    totalTax: Number,
    totalWithVatTax: Number,
    expenseBreakdown: Object,
    clients: Array,
    officeStaff: Array,
    subcategories: Array,
});

const showAddModal = ref(false);
const showDetails = ref(false);
const editingEntry = ref(null);
const filterSubcategory = ref(null);
const clientSearch = ref('');
const filteredClients = ref(props.clients || []);
const showClientDropdown = ref(false);
const clientDropdownRef = ref(null);
const isEmployeeCategory = computed(() => props.category === 'employee_manpower');
const isSalarySubcategory = computed(() => {
    if (!isEmployeeCategory.value) return false;
    const value = (form.value.subcategory || '').toString().trim().toLowerCase();
    return value.replace(/&/g, 'and') === 'salaries and wages';
});
const setBodyScrollLock = (locked) => {
    document.body.style.overflow = locked ? 'hidden' : '';
};

const form = ref({
    client_id: null,
    staff_id: null,
    subcategory: '',
    description: '',
    amount: 0,
    salary_amount: 0,
    bonus_amount: 0,
    paid_amount: 0,
    due_amount: 0,
    vat_rate: 0,
    tax_rate: 0,
    notes: '',
});

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
    if (clientDropdownRef.value && !clientDropdownRef.value.contains(event.target)) {
        showClientDropdown.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    setBodyScrollLock(false);
});

watch(
    () => showAddModal.value || !!editingEntry.value,
    (isOpen) => setBodyScrollLock(isOpen)
);

const filteredEntries = computed(() => {
    if (!filterSubcategory.value) {
        return props.entries;
    }
    return props.entries.filter(e => e.subcategory === filterSubcategory.value);
});

const filterActive = computed(() => {
    return filterSubcategory.value !== null;
});

const calculatedVat = computed(() => {
    if (!form.value.amount || !form.value.vat_rate) return 0;
    return (form.value.amount * form.value.vat_rate) / 100;
});

const calculatedTax = computed(() => {
    if (!form.value.amount || !form.value.tax_rate) return 0;
    return (form.value.amount * form.value.tax_rate) / 100;
});

const totalWithVatTaxPreview = computed(() => {
    return (form.value.amount || 0) + calculatedVat.value + calculatedTax.value;
});

watch(
    () => [form.value.salary_amount, form.value.bonus_amount, form.value.paid_amount, isSalarySubcategory.value],
    () => {
        if (!isSalarySubcategory.value) return;
        const salary = Number(form.value.salary_amount || 0);
        const bonus = Number(form.value.bonus_amount || 0);
        const paid = Number(form.value.paid_amount || 0);
        const due = Math.max(0, salary + bonus - paid);
        form.value.due_amount = due;
        form.value.amount = paid;
        form.value.vat_rate = 0;
    }
);

const money = (value) => {
    if (value === null || value === undefined) return '0.00';
    return new Intl.NumberFormat('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(value);
};

const getBreakdown = (subcategory) => {
    return props.expenseBreakdown[subcategory] || { amount: 0, vat_amount: 0, tax_amount: 0, total: 0 };
};

const filterBySubcategory = (subcategory) => {
    filterSubcategory.value = subcategory;
    showDetails.value = true;
};

const clearFilter = () => {
    filterSubcategory.value = null;
};

const quickAdd = (subcategoryName) => {
    form.value.subcategory = subcategoryName;
    // Set VAT rate from subcategory
    const selected = props.subcategories.find(sub => sub.name === subcategoryName);
    if (selected) {
        form.value.vat_rate = selected.vat_rate;
    }
    showAddModal.value = true;
};

const filterClients = () => {
    const search = clientSearch.value.toLowerCase();
    if (!search) {
        filteredClients.value = props.clients || [];
    } else {
        filteredClients.value = (props.clients || []).filter(client =>
            client.name.toLowerCase().includes(search) ||
            client.phone_number.toLowerCase().includes(search)
        );
    }
};

const selectClient = (client) => {
    form.value.client_id = client.id;
    clientSearch.value = `${client.name} (${client.phone_number})`;
    showClientDropdown.value = false;
};

// The server can refuse an entry for reasons this form has no field for — a
// closed accounting period, for one — so show whatever it said rather than
// leaving the dialog open with no explanation.
const showErrors = (errors) => {
    const messages = Object.values(errors).flat().filter(Boolean);

    if (messages.length) {
        alert(messages.join('\n'));
    }
};

const submitForm = () => {
    if (isEmployeeCategory.value) {
        if (!form.value.staff_id) {
            alert('Please select a staff member');
            return;
        }
    }
    // Client is optional for administrative / selling & marketing / general expenses.

    const data = {
        ...form.value,
        accounting_period_id: props.period.id,
        category: props.category,
    };

    if (editingEntry.value) {
        router.put(`/accounting/operating-expenses/${editingEntry.value.id}`, data, {
            onSuccess: () => closeModal(),
            onError: showErrors,
        });
    } else {
        router.post('/accounting/operating-expenses', data, {
            onSuccess: () => closeModal(),
            onError: showErrors,
        });
    }
};

const editEntry = (entry) => {
    editingEntry.value = entry;
    form.value = {
        client_id: entry.client_id || null,
        staff_id: entry.staff_id || null,
        subcategory: entry.subcategory,
        description: entry.description,
        amount: entry.amount,
        salary_amount: entry.salary_amount || 0,
        bonus_amount: entry.bonus_amount || 0,
        paid_amount: entry.paid_amount || 0,
        due_amount: entry.due_amount || 0,
        vat_rate: entry.vat_rate,
        tax_rate: entry.tax_rate || 0,
        notes: entry.notes || '',
    };
    // Set client search value
    if (entry.client) {
        clientSearch.value = `${entry.client.name} (${entry.client.phone_number})`;
    } else if (entry.staff) {
        clientSearch.value = entry.staff.name;
    } else {
        clientSearch.value = 'No Client (Organization-wide)';
    }
};

const deleteEntry = (entry) => {
    if (confirm('Are you sure you want to delete this operating expense entry?')) {
        router.delete(`/accounting/operating-expenses/${entry.id}`);
    }
};

const closeModal = () => {
    showAddModal.value = false;
    editingEntry.value = null;
    clientSearch.value = '';
    showClientDropdown.value = false;
    form.value = {
        client_id: null,
        staff_id: null,
        subcategory: '',
        description: '',
        amount: 0,
        salary_amount: 0,
        bonus_amount: 0,
        paid_amount: 0,
        due_amount: 0,
        vat_rate: 0,
        tax_rate: 0,
        notes: '',
    };
};
</script>
