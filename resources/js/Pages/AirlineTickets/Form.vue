<template>
    <Head :title="isEdit ? 'Edit Ticket' : 'New Ticket'" />

    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Page Header -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="bg-[#1d4ed8] px-6 py-7 text-white flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 rounded-xl bg-white/10 flex items-center justify-center">
                            <font-awesome-icon icon="plane" class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold">{{ isEdit ? 'Edit Ticket' : 'New Airline Ticket' }}</h1>
                            <p class="text-blue-200 text-sm mt-0.5">{{ isEdit ? 'Update ticket details' : 'Add a new passenger ticket' }}</p>
                        </div>
                    </div>
                    <Link href="/airline-tickets" class="flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 rounded-xl text-sm font-medium transition">
                        <font-awesome-icon icon="arrow-left" class="w-4 h-4" />
                        Back
                    </Link>
                </div>
            </div>

            <!-- Form Card -->
            <form @submit.prevent="submit" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-6">
                <!-- Every refusal is listed, including fields that have no message slot of their own. -->
                <div v-if="Object.keys(form.errors).length" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                    <p class="font-bold">This ticket could not be saved:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li v-for="(message, key) in form.errors" :key="key">{{ message }}</li>
                    </ul>
                </div>

                <!-- Errors -->
                <div v-if="Object.keys(form.errors).length" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700 space-y-1">
                    <p v-for="(err, field) in form.errors" :key="field">{{ err }}</p>
                </div>

                <!-- Section: Passenger -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="section-title mb-0">Passenger Info</h2>
                        <span class="text-xs text-gray-400">{{ 1 + form.additional_passengers.length }} passenger(s) under this PNR</span>
                    </div>
                    <div class="mb-4 flex items-start gap-2 rounded-xl border border-sky-100 bg-sky-50 px-4 py-2.5 text-xs text-sky-800">
                        <font-awesome-icon icon="circle-info" class="mt-0.5 w-3.5 h-3.5 flex-shrink-0" />
                        <span>Every passenger listed here is added to the <strong>Client list</strong> automatically on save. A passenger whose passport already exists is linked to that client instead of being duplicated.</span>
                    </div>

                    <!-- Pick an existing client to fill the first passenger's details -->
                    <div class="mb-4">
                        <label class="label">Existing client <span class="text-gray-400 font-normal">(optional — fills the first passenger below)</span></label>
                        <div class="flex items-center gap-2 sm:max-w-lg">
                            <div class="flex-1">
                                <SearchableSelect
                                    v-model="form.client_id"
                                    :options="clients ?? []"
                                    placeholder="— New passenger, client created automatically —"
                                    @change="handleClientChange"
                                />
                            </div>
                            <button
                                v-if="form.client_id"
                                type="button"
                                @click="form.client_id = null"
                                title="Unlink this client"
                                class="h-[38px] flex-shrink-0 rounded-lg border border-gray-200 px-3 text-xs font-semibold text-gray-500 hover:bg-gray-50 transition"
                            >
                                Clear
                            </button>
                        </div>
                        <p v-if="selectedClient" class="mt-1.5 text-xs text-emerald-700">
                            Details filled from <strong>{{ selectedClient.name }}</strong> — edit any field below if the ticket differs.
                        </p>
                    </div>

                    <!-- Passenger rows (multiple under one PNR) -->
                    <div class="space-y-3">
                        <!-- Primary passenger -->
                        <div class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_1fr_auto] gap-3 sm:items-end">
                            <div>
                                <label class="label">Full Name <span class="req">*</span></label>
                                <input v-model="form.passenger_name" type="text" class="input" placeholder="Full name" />
                                <p v-if="form.errors.passenger_name" class="err">{{ form.errors.passenger_name }}</p>
                            </div>
                            <div>
                                <label class="label">Passport Number <span class="req">*</span></label>
                                <input v-model="form.passport_number" type="text" class="input font-mono" placeholder="e.g. AB1234567" />
                                <p v-if="form.errors.passport_number" class="err">{{ form.errors.passport_number }}</p>
                            </div>
                            <div>
                                <label class="label">Ticket Number</label>
                                <input v-model="form.ticket_number" type="text" class="input font-mono" placeholder="e.g. 997-1234567890" />
                            </div>
                            <button
                                type="button"
                                @click="addPassenger"
                                title="Add another passenger"
                                class="h-[42px] w-[42px] flex-shrink-0 flex items-center justify-center rounded-xl bg-emerald-500 text-white hover:bg-emerald-600 transition"
                            >
                                <font-awesome-icon icon="plus" class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Additional passengers -->
                        <div
                            v-for="(p, idx) in form.additional_passengers"
                            :key="idx"
                            class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_1fr_auto] gap-3 sm:items-end"
                        >
                            <div>
                                <label class="label sm:hidden">Full Name <span class="req">*</span></label>
                                <input v-model="p.passenger_name" type="text" class="input" placeholder="Full name" />
                            </div>
                            <div>
                                <label class="label sm:hidden">Passport Number <span class="req">*</span></label>
                                <input v-model="p.passport_number" type="text" class="input font-mono" placeholder="e.g. AB1234567" />
                            </div>
                            <div>
                                <label class="label sm:hidden">Ticket Number</label>
                                <input v-model="p.ticket_number" type="text" class="input font-mono" placeholder="e.g. 997-1234567890" />
                            </div>
                            <button
                                type="button"
                                @click="removePassenger(idx)"
                                title="Remove passenger"
                                class="h-[42px] w-[42px] flex-shrink-0 flex items-center justify-center rounded-xl border border-red-200 text-red-500 hover:bg-red-50 transition"
                            >
                                <font-awesome-icon icon="trash" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Contact / booking-level fields -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 pt-4 border-t border-gray-100">
                        <div>
                            <label class="label">Phone</label>
                            <input v-model="form.passenger_phone" type="text" class="input" placeholder="+880..." />
                        </div>
                        <div>
                            <label class="label">Email <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input id="passenger_email" v-model="form.passenger_email" type="email" class="input" placeholder="email@example.com" />
                            <p v-if="form.errors.passenger_email" class="err">{{ form.errors.passenger_email }}</p>
                        </div>
                        <div>
                            <label class="label">Secondary Email <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input id="secondary_email" v-model="form.secondary_email" type="email" class="input" placeholder="copy@example.com" />
                            <p v-if="form.errors.secondary_email" class="err">{{ form.errors.secondary_email }}</p>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100" />

                <!-- Section: Ticket Info -->
                <div>
                    <h2 class="section-title">Ticket Information</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="label">Airline PNR Number</label>
                            <input v-model="form.pnr" type="text" class="input font-mono" placeholder="e.g. ABCDEF" />
                        </div>
                        <div>
                            <label class="label">Reservation / Guest PNR</label>
                            <input v-model="form.reservation_pnr" type="text" class="input font-mono" placeholder="e.g. GUEST123" />
                        </div>
                        <div>
                            <label class="label">Ticket Class</label>
                            <select v-model="form.ticket_class" class="input">
                                <option value="">— Select —</option>
                                <option value="Economy">Economy</option>
                                <option value="Premium Economy">Premium Economy</option>
                                <option value="Business">Business</option>
                                <option value="First">First</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Issue Date</label>
                            <input v-model="form.issue_date" type="date" class="input" />
                        </div>
                        <div>
                            <label class="label">Price <span class="text-gray-400 font-normal">()</span></label>
                            <input
                                v-model="form.total_amount"
                                name="total_amount"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                :readonly="!!priceLockedBy"
                                class="input"
                                :class="priceLockedBy ? 'cursor-not-allowed !bg-gray-50 text-gray-500' : ''"
                            />
                            <p v-if="priceLockedBy" class="mt-1 text-xs text-amber-700">Set by invoice {{ priceLockedBy }}.</p>
                            <p v-else class="mt-1 text-xs text-gray-400">Carried to Payment Air Ticket.</p>
                            <p v-if="form.errors.total_amount" class="err">{{ form.errors.total_amount }}</p>
                        </div>
                        <div>
                            <label class="label">Status <span class="req">*</span></label>
                            <select v-model="form.status" class="input">
                                <option value="confirmed">Confirmed</option>
                                <option value="rescheduled">Rescheduled</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="flown">Flown</option>
                            </select>
                        </div>
                    </div>

                </div>

                <hr class="border-gray-100" />

                <!-- Section: Luggage & Amenities -->
                <div>
                    <h2 class="section-title">Luggage &amp; Amenities</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                            <h3 class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-3 flex items-center gap-2">
                                <font-awesome-icon icon="suitcase-rolling" class="w-3.5 h-3.5" /> Hand Luggage
                            </h3>
                            <div>
                                <label class="label">Maximum Weight (kg)</label>
                                <input v-model="form.hand_luggage_max_weight" type="text" class="input" placeholder="e.g. 7" />
                            </div>
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                            <h3 class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-3 flex items-center gap-2">
                                <font-awesome-icon icon="suitcase" class="w-3.5 h-3.5" /> Cabin Luggage
                            </h3>
                            <div>
                                <label class="label">Maximum Weight (kg)</label>
                                <input v-model="form.cabin_luggage_max_weight" type="text" class="input" placeholder="e.g. 30" />
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <span class="label mb-0">Complementary Food</span>
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-500">No</span>
                            <button
                                type="button"
                                @click="form.complementary_food = !form.complementary_food"
                                :class="['relative inline-flex h-6 w-11 items-center rounded-full transition-colors', form.complementary_food ? 'bg-emerald-500' : 'bg-gray-200']"
                            >
                                <span :class="['inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform', form.complementary_food ? 'translate-x-6' : 'translate-x-1']"></span>
                            </button>
                            <span class="text-sm text-gray-500">Yes</span>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100" />

                <!-- Section: Airline -->
                <div>
                    <h2 class="section-title">Flight Details</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Airline Name <span class="req">*</span></label>
                            <AirlineCombobox v-model="form.airline_name" placeholder="Search airline..." />
                            <p v-if="form.errors.airline_name" class="err">{{ form.errors.airline_name }}</p>
                        </div>
                        <div>
                            <label class="label">Flight Number <span class="req">*</span></label>
                            <input v-model="form.flight_number" type="text" class="input" placeholder="e.g. BG-001" />
                            <p v-if="form.errors.flight_number" class="err">{{ form.errors.flight_number }}</p>
                        </div>
                    </div>
                </div>

                <!-- Journey: one segment per flight, the way a ticket is really built -->
                <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <h3 class="text-xs font-bold text-blue-700 uppercase tracking-widest flex items-center gap-2">
                            <font-awesome-icon icon="plane-departure" class="w-3.5 h-3.5" /> Journey
                        </h3>
                        <div class="inline-flex rounded-lg border border-blue-200 bg-white p-0.5">
                            <button
                                v-for="option in tripTypes"
                                :key="option.value"
                                type="button"
                                @click="setTripType(option.value)"
                                :class="['px-3 py-1.5 text-xs font-semibold rounded-md transition',
                                    form.trip_type === option.value ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-50']"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </div>

                    <p v-if="form.errors.legs" class="err mb-2">{{ form.errors.legs }}</p>

                    <div v-for="(leg, idx) in form.legs" :key="idx">
                        <div class="rounded-lg border border-blue-100 bg-white p-3">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-blue-700">
                                    Flight {{ idx + 1 }}
                                    <span class="font-semibold text-gray-400">· {{ legLabel(idx) }}</span>
                                </span>
                                <button
                                    v-if="form.legs.length > 1"
                                    type="button"
                                    @click="removeLeg(idx)"
                                    class="text-red-400 hover:text-red-600 text-xs"
                                    title="Remove this flight"
                                >
                                    <font-awesome-icon icon="trash" />
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="label">From <span class="req">*</span></label>
                                    <AirportCombobox v-model="leg.origin" placeholder="Search departure airport..." />
                                    <p v-if="form.errors[`legs.${idx}.origin`]" class="err">{{ form.errors[`legs.${idx}.origin`] }}</p>
                                    <div class="mt-2 grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="label">Terminal</label>
                                            <input v-model="leg.departure_terminal" type="text" class="input" placeholder="e.g. T2" />
                                        </div>
                                        <div>
                                            <label class="label">Gate</label>
                                            <input v-model="leg.departure_gate" type="text" class="input" placeholder="e.g. 12B" />
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="label">To <span class="req">*</span></label>
                                    <AirportCombobox v-model="leg.destination" placeholder="Search arrival airport..." />
                                    <p v-if="form.errors[`legs.${idx}.destination`]" class="err">{{ form.errors[`legs.${idx}.destination`] }}</p>
                                </div>
                                <div>
                                    <label class="label">Departure Date <span class="req">*</span></label>
                                    <input v-model="leg.departure_date" type="date" class="input" />
                                    <p v-if="form.errors[`legs.${idx}.departure_date`]" class="err">{{ form.errors[`legs.${idx}.departure_date`] }}</p>
                                </div>
                                <div>
                                    <label class="label">Departure Time</label>
                                    <input v-model="leg.departure_time" type="time" class="input" />
                                </div>
                                <div>
                                    <label class="label">Arrival Date</label>
                                    <input v-model="leg.arrival_date" type="date" class="input" />
                                </div>
                                <div>
                                    <label class="label">Arrival Time</label>
                                    <input v-model="leg.arrival_time" type="time" class="input" />
                                </div>
                                <div>
                                    <label class="label">Airline <span class="text-gray-400 font-normal">(same as above if blank)</span></label>
                                    <input v-model="leg.airline_name" type="text" class="input" :placeholder="form.airline_name || 'e.g. Emirates'" />
                                </div>
                                <div>
                                    <label class="label">Flight Number</label>
                                    <input v-model="leg.flight_number" type="text" class="input" :placeholder="idx === 0 ? (form.flight_number || 'e.g. EK585') : 'e.g. EK586'" />
                                </div>
                            </div>

                            <!-- Transit on this flight -->
                            <div class="mt-3 rounded-lg border border-amber-100 bg-amber-50/40 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-amber-700 uppercase tracking-widest flex items-center gap-2">
                                        <font-awesome-icon icon="rotate" class="w-3 h-3" /> Transit
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-gray-500">No</span>
                                        <button
                                            type="button"
                                            @click="toggleLegTransit(leg)"
                                            :class="['relative inline-flex h-5 w-9 items-center rounded-full transition-colors', leg.has_transit ? 'bg-amber-500' : 'bg-gray-200']"
                                        >
                                            <span :class="['inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform', leg.has_transit ? 'translate-x-5' : 'translate-x-1']"></span>
                                        </button>
                                        <span class="text-xs text-gray-500">Yes</span>
                                    </div>
                                </div>

                                <div v-if="leg.has_transit" class="mt-3 space-y-3">
                                    <div v-for="(transit, tIdx) in leg.transits" :key="tIdx" class="bg-white rounded-lg border border-amber-100 p-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-xs font-semibold text-amber-600">Transit {{ tIdx + 1 }}</span>
                                            <button v-if="leg.transits.length > 1" type="button" @click="removeTransit(leg, tIdx)" class="text-red-400 hover:text-red-600 text-xs">
                                                <font-awesome-icon icon="trash" />
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div class="sm:col-span-2">
                                                <label class="label">Transit Airport</label>
                                                <AirportCombobox v-model="transit.at" placeholder="Search transit airport..." />
                                            </div>
                                            <div>
                                                <label class="label">Transit Arrival Date</label>
                                                <input v-model="transit.arrival_date" type="date" class="input" />
                                            </div>
                                            <div>
                                                <label class="label">Transit Arrival Time</label>
                                                <input v-model="transit.arrival_time" type="time" class="input" />
                                            </div>
                                            <div>
                                                <label class="label">Transit Departure Date</label>
                                                <input v-model="transit.departure_date" type="date" class="input" />
                                            </div>
                                            <div>
                                                <label class="label">Transit Departure Time</label>
                                                <input v-model="transit.departure_time" type="time" class="input" />
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="label">Layover Time</label>
                                                <input
                                                    :value="layoverLabel(transit)"
                                                    type="text"
                                                    class="input bg-gray-50 cursor-not-allowed"
                                                    readonly
                                                    placeholder="Fills in from the arrival and departure above"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" @click="addTransit(leg)" class="flex items-center gap-2 text-xs text-amber-600 hover:text-amber-800 font-medium transition">
                                        <font-awesome-icon icon="circle-plus" class="w-3.5 h-3.5" />
                                        Add More Transit
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Wait between this flight and the next -->
                        <p v-if="impossibleConnection(idx)" class="my-2 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                            <font-awesome-icon icon="circle-exclamation" class="mt-0.5 w-3 h-3 flex-shrink-0" />
                            <span>{{ impossibleConnection(idx) }}</span>
                        </p>
                        <p v-else-if="connectionLabel(idx)" class="my-2 flex items-center gap-2 text-xs font-semibold text-blue-700">
                            <font-awesome-icon icon="rotate" class="w-3 h-3" />
                            {{ connectionLabel(idx) }} in {{ form.legs[idx].destination || 'between flights' }} before the next flight
                        </p>
                        <div v-else class="h-3"></div>
                    </div>

                    <button
                        v-if="form.legs.length < maxLegs"
                        type="button"
                        @click="addLeg"
                        class="flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 font-medium transition"
                    >
                        <font-awesome-icon icon="circle-plus" class="w-4 h-4" />
                        Add Another Flight
                    </button>
                </div>

                <!-- Cancellation Policy -->
                <div class="rounded-xl border border-red-100 bg-red-50/30 p-4">
                    <h3 class="text-xs font-bold text-red-700 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <font-awesome-icon icon="ban" class="w-3.5 h-3.5" /> Cancellation Policy
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex flex-wrap items-center gap-2 text-gray-700">
                            <span>Free cancellation before</span>
                            <input v-model="form.free_cancellation_days" type="number" min="0" class="input !w-20 !py-1.5 shrink-0 text-center" placeholder="0" />
                            <span>days.</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-gray-700">
                            <span>Partial cancellation before</span>
                            <input v-model="form.partial_cancellation_days" type="number" min="0" class="input !w-20 !py-1.5 shrink-0 text-center" placeholder="0" />
                            <span>days, charged</span>
                            <input v-model="form.partial_cancellation_percent" type="number" min="0" max="100" step="0.01" class="input !w-20 !py-1.5 shrink-0 text-center" placeholder="0" />
                            <span>% of the ticket fee.</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-gray-700">
                            <span>No refund before</span>
                            <input v-model="form.no_refund_hours" type="number" min="0" class="input !w-20 !py-1.5 shrink-0 text-center" placeholder="0" />
                            <span>hours.</span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div>
                    <label class="label">Notes</label>
                    <textarea v-model="form.notes" rows="3" class="input resize-none" placeholder="Any additional notes..."></textarea>
                </div>

                <div>
                    <label class="label">Attachment <span class="text-gray-400 font-normal">(optional)</span></label>
                    <div class="flex items-center gap-2">
                        <input
                            id="attachments"
                            ref="attachmentInput"
                            type="file"
                            class="input min-w-0 flex-1 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            multiple
                            @change="handleAttachment"
                        />
                        <button
                            v-if="form.attachments.length"
                            type="button"
                            class="shrink-0 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                            @click="cancelAttachment"
                        >
                            Cancel
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">You can upload multiple PDF or image files. Maximum 10MB per file.</p>
                    <p v-if="attachmentError" class="err">{{ attachmentError }}</p>
                    <div v-if="existingAttachments.length && form.attachments.length === 0" class="mt-2 text-sm text-gray-600">
                        Current files:
                        <div class="mt-2 flex flex-wrap gap-2">
                            <a
                                v-for="attachment in existingAttachments"
                                :key="attachment.url"
                                :href="attachment.url"
                                target="_blank"
                                class="inline-flex items-center rounded-lg bg-blue-50 px-3 py-1.5 font-semibold text-blue-700 hover:bg-blue-100"
                            >
                                {{ attachment.name }}
                            </a>
                        </div>
                    </div>
                    <div v-else-if="form.attachments.length" class="mt-2 text-sm text-gray-600">
                        Selected files:
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span
                                v-for="file in form.attachments"
                                :key="file.name + file.size"
                                class="inline-flex items-center rounded-lg bg-gray-100 px-3 py-1.5 font-semibold text-gray-700"
                            >
                                {{ file.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <Link href="/airline-tickets" class="px-5 py-2.5 rounded-full text-sm font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-[#1d4ed8] text-white px-6 py-2.5 rounded-full text-sm font-semibold hover:bg-[#1e40af] transition disabled:opacity-60 flex items-center gap-2"
                    >
                        <font-awesome-icon v-if="form.processing" icon="spinner" class="w-3.5 h-3.5 animate-spin" />
                        {{ isEdit ? 'Update Ticket' : 'Create Ticket' }}
                    </button>
                </div>

            </form>
        </div>
    </div>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AirlineCombobox from '@/Components/AirlineCombobox.vue';
import AirportCombobox from '@/Components/AirportCombobox.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
    ticket:  Object,
    clients: Array,
    priceLockedBy: { type: String, default: null },
});

const isEdit = computed(() => !!props.ticket);
const attachmentInput = ref(null);


const form = useForm({
    client_id:       props.ticket?.client_id       ?? null,
    passenger_name:  props.ticket?.passenger_name  ?? '',
    passenger_email: props.ticket?.passenger_email ?? '',
    secondary_email: props.ticket?.secondary_email ?? '',
    passenger_phone: props.ticket?.passenger_phone ?? '',
    passport_number: props.ticket?.passport_number ?? '',
    airline_name:    props.ticket?.airline_name    ?? '',
    flight_number:   props.ticket?.flight_number   ?? '',
    pnr:             props.ticket?.pnr             ?? '',
    reservation_pnr: props.ticket?.reservation_pnr ?? '',
    ticket_number:   props.ticket?.ticket_number   ?? '',
    additional_passengers: props.ticket?.additional_passengers?.map(p => ({
        passenger_name:  p.passenger_name  ?? '',
        passport_number: p.passport_number ?? '',
        ticket_number:   p.ticket_number   ?? '',
        client_id:       p.client_id       ?? null,
    })) ?? [],
    ticket_class:    props.ticket?.ticket_class    ?? '',
    hand_luggage_kg:          props.ticket?.hand_luggage_kg          ?? '',
    hand_luggage_max_weight:  props.ticket?.hand_luggage_max_weight  ?? '',
    cabin_luggage_kg:         props.ticket?.cabin_luggage_kg         ?? '',
    cabin_luggage_max_weight: props.ticket?.cabin_luggage_max_weight ?? '',
    complementary_food:       props.ticket?.complementary_food       ?? false,
    issue_date:      props.ticket?.issue_date      ?? '',
    total_amount:    Number(props.ticket?.total_amount) > 0 ? props.ticket.total_amount : '',
    terminal:        props.ticket?.terminal        ?? '',
    gate:            props.ticket?.gate            ?? '',
    trip_type:       props.ticket?.trip_type       ?? 'one_way',
    legs:            existingLegs(),
    status:          props.ticket?.status          ?? 'confirmed',
    notes:           props.ticket?.notes           ?? '',
    attachments:     [],
    free_cancellation_days:       props.ticket?.free_cancellation_days       ?? '',
    partial_cancellation_days:    props.ticket?.partial_cancellation_days    ?? '',
    partial_cancellation_percent: props.ticket?.partial_cancellation_percent ?? '',
    no_refund_hours:              props.ticket?.no_refund_hours              ?? '',
});

const existingAttachments = computed(() => props.ticket?.attachments ?? []);
const attachmentError = computed(() => form.errors.attachments || form.errors['attachments.0'] || '');

const selectedClient = computed(
    () => (props.clients ?? []).find(c => c.id === form.client_id) ?? null
);

/**
 * Copy a picked client's details onto the first passenger.
 *
 * Name and passport identify the person, so they always follow the client.
 * Phone and email only overwrite when the client actually has one — a ticket
 * often carries a different contact (an agent's, say) that shouldn't be lost.
 */
const handleClientChange = () => {
    const client = selectedClient.value;
    if (!client) return;

    form.passenger_name  = client.name ?? '';
    form.passport_number = client.passport_number ?? '';

    if (client.mobile) form.passenger_phone = client.mobile;
    if (client.email)  form.passenger_email = client.email;

    form.clearErrors('passenger_name', 'passenger_email');
};

function addPassenger() {
    form.additional_passengers.push({ passenger_name: '', passport_number: '', ticket_number: '', client_id: null });
}

function removePassenger(idx) {
    form.additional_passengers.splice(idx, 1);
}

function blankTransit() {
    return { at: '', arrival_date: '', arrival_time: '', departure_date: '', departure_time: '' };
}

function blankLeg(from = '', to = '') {
    return {
        origin: from, destination: to, departure_date: '', departure_time: '',
        arrival_date: '', arrival_time: '', airline_name: '', flight_number: '',
        departure_terminal: '', departure_gate: '',
        has_transit: false, transits: [blankTransit()],
    };
}

/** A saved ticket arrives with its segments; a new one starts with a single flight. */
function existingLegs() {
    const saved = props.ticket?.legs ?? [];

    if (!saved.length) return [blankLeg()];

    return saved.map(leg => ({
        origin: leg.origin ?? '',
        destination: leg.destination ?? '',
        departure_date: leg.departure_date ?? '',
        departure_time: (leg.departure_time ?? '').slice(0, 5),
        arrival_date: leg.arrival_date ?? '',
        arrival_time: (leg.arrival_time ?? '').slice(0, 5),
        airline_name: leg.airline_name ?? '',
        flight_number: leg.flight_number ?? '',
        departure_terminal: leg.departure_terminal ?? '',
        departure_gate: leg.departure_gate ?? '',
        has_transit: Boolean(leg.has_transit),
        transits: leg.transits?.length ? leg.transits.map(t => ({ ...t })) : [blankTransit()],
    }));
}

const tripTypes = [
    { value: 'one_way', label: 'One Way' },
    { value: 'round_trip', label: 'Round Trip' },
    { value: 'multi_city', label: 'Multi City' },
];

const maxLegs = 6;

function legLabel(idx) {
    if (form.trip_type === 'round_trip') return idx === 0 ? 'Outbound' : 'Return';
    if (form.trip_type === 'one_way') return 'Outbound';

    return idx === 0 ? 'First flight' : `Hop ${idx + 1}`;
}

/** True while nothing has been typed into a flight — safe to fill or drop. */
function legIsUntouched(leg) {
    return !leg.departure_date && !leg.departure_time && !leg.arrival_date
        && !leg.arrival_time && !leg.flight_number && !leg.has_transit;
}

/**
 * Switching the trip type shapes the journey: a return adds the way home,
 * reversed from the outbound as a starting point. Anything already typed is
 * left alone — the suggestion is never worth losing your work over.
 */
function setTripType(type) {
    form.trip_type = type;

    if (type === 'one_way') {
        // Only drop the extra flights nobody has filled in.
        while (form.legs.length > 1 && legIsUntouched(form.legs[form.legs.length - 1])) {
            form.legs.pop();
        }
        return;
    }

    if (form.legs.length === 1) {
        const first = form.legs[0];
        form.legs.push(type === 'round_trip'
            ? blankLeg(first.destination, first.origin)
            : blankLeg(first.destination, ''));
    }
}

function addLeg() {
    if (form.legs.length >= maxLegs) return;

    const last = form.legs[form.legs.length - 1];
    form.legs.push(blankLeg(last.destination, ''));

    if (form.trip_type === 'one_way') form.trip_type = 'multi_city';
    if (form.trip_type === 'round_trip' && form.legs.length > 2) form.trip_type = 'multi_city';
}

function removeLeg(idx) {
    form.legs.splice(idx, 1);

    if (form.legs.length === 1) form.trip_type = 'one_way';
}

function toggleLegTransit(leg) {
    leg.has_transit = !leg.has_transit;

    if (leg.has_transit && !leg.transits.length) leg.transits.push(blankTransit());
}

function addTransit(leg) {
    leg.transits.push(blankTransit());
}

/**
 * Say so plainly when the next flight leaves before this one lands — the kind
 * of typo that is easy to make and impossible to spot on a printed ticket.
 */
function impossibleConnection(idx) {
    const leg = form.legs[idx];
    const next = form.legs[idx + 1];
    if (!leg || !next) return '';

    const lands = moment(leg.arrival_date, leg.arrival_time) ?? moment(leg.departure_date, leg.departure_time);
    const leaves = moment(next.departure_date, next.departure_time);
    if (!lands || !leaves || leaves >= lands) return '';

    const landed = leg.arrival_date ? 'lands' : 'departs';

    return `Flight ${idx + 2} leaves before flight ${idx + 1} ${landed}. Check the dates and times.`;
}

function moment(date, time) {
    if (!date) return null;

    const value = new Date(`${date}T${(time || '00:00').slice(0, 5)}`);

    return Number.isNaN(value.getTime()) ? null : value;
}

/** The wait at the airport between landing on one flight and boarding the next. */
function connectionLabel(idx) {
    const leg = form.legs[idx];
    const next = form.legs[idx + 1];
    if (!leg || !next) return '';

    return layoverLabel({
        arrival_date: leg.arrival_date,
        arrival_time: leg.arrival_time,
        departure_date: next.departure_date,
        departure_time: next.departure_time,
    });
}

/**
 * How long the passenger waits at this airport. A missing departure date is
 * read as the same day, rolling to the next when the plane leaves earlier in
 * the clock than it landed. Mirrors AirlineTicket::layoverMinutes().
 */
function layoverLabel(transit) {
    const { arrival_date: aDate, arrival_time: aTime, departure_date: dDate, departure_time: dTime } = transit ?? {};
    if (!aTime || !dTime) return '';

    const day = aDate || dDate || '2000-01-01';
    const arrival   = new Date(`${aDate || day}T${aTime}`);
    const departure = new Date(`${dDate || day}T${dTime}`);
    if (Number.isNaN(arrival.getTime()) || Number.isNaN(departure.getTime())) return '';

    if (departure < arrival && !dDate) departure.setDate(departure.getDate() + 1);

    const minutes = Math.round((departure - arrival) / 60000);
    if (minutes < 0) return '';

    const days  = Math.floor(minutes / 1440);
    const hours = Math.floor((minutes % 1440) / 60);
    const mins  = minutes % 60;

    return [
        days ? `${days}d` : '',
        hours ? `${hours}h` : '',
        mins || (!days && !hours) ? `${mins}m` : '',
    ].filter(Boolean).join(' ');
}

function removeTransit(leg, idx) {
    leg.transits.splice(idx, 1);
}

function handleAttachment(event) {
    form.attachments = Array.from(event.target.files ?? []);
}

function cancelAttachment() {
    form.attachments = [];
    form.clearErrors('attachments');
    if (attachmentInput.value) attachmentInput.value.value = '';
}

function focusField(fieldName) {
    nextTick(() => {
        const el = document.getElementById(fieldName)
            || document.querySelector(`[name="${fieldName}"]`)
            || document.querySelector(`[data-field="${fieldName}"]`);

        // No input carries that name (a passenger row, a transit time…): bring
        // the error list at the top of the form into view instead.
        if (!el) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        el.scrollIntoView({ behavior: 'smooth', block: 'center' });

        if (typeof el.focus === 'function') {
            el.focus({ preventScroll: true });
        }
    });
}

function focusFirstError(errors = form.errors) {
    const firstField = Object.keys(errors || {})[0];
    if (firstField) {
        focusField(firstField.replace(/\.\d+$/, ''));
    }
}

function submit() {
    form.clearErrors('passenger_email', 'secondary_email', 'attachments');
    const email = (form.passenger_email || '').trim();
    const secondaryEmail = (form.secondary_email || '').trim();

    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        form.setError('passenger_email', 'Please enter a valid email address, or leave it blank.');
        focusField('passenger_email');
        return;
    }

    if (secondaryEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(secondaryEmail)) {
        form.setError('secondary_email', 'Please enter a valid secondary email address, or leave it blank.');
        focusField('secondary_email');
        return;
    }

    if (email && secondaryEmail && email.toLowerCase() === secondaryEmail.toLowerCase()) {
        form.setError('secondary_email', 'Secondary email must be different from the main email.');
        focusField('secondary_email');
        return;
    }

    if (isEdit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/airline-tickets/${props.ticket.id}`, {
            forceFormData: true,
            onError: focusFirstError,
        });
    } else {
        form.post('/airline-tickets', {
            forceFormData: true,
            onError: focusFirstError,
        });
    }
}
</script>

<style scoped>
.section-title { @apply text-sm font-bold text-gray-500 uppercase tracking-widest mb-4; }
.label { @apply block text-sm font-medium text-gray-700 mb-1.5; }
.input { @apply w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white; }
.req   { @apply text-red-500; }
.err   { @apply text-xs text-red-500 mt-1; }
</style>
