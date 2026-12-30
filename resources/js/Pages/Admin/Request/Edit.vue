<script setup>
import { Link as InertiaLink, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { FileText, Activity, Calculator, Link } from '@lucide/vue';
import { formatCents } from '@/Support/money.js';

const { t } = useI18n();

const props = defineProps({
    tripRequest: Object,
    // The number of travelers as the mails show it, "more than 6" included
    travelersLabel: String,
    // The departure of a request for a group trip, see DepartureResource; null for an individual trip
    departure: { type: Object, default: null },
    // The saved price calculations for this request: [{ id, title, display_price }], prices in cents
    calculations: Array,
    statusOptions: Array,
    bookingOptions: Array,
});

const departureDate = (value) => new Intl.DateTimeFormat('nl', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${value}T00:00:00`));

const form = useForm({
    status: props.tripRequest.status,
    notes: props.tripRequest.notes ?? '',
    booking_id: props.tripRequest.booking_id ? String(props.tripRequest.booking_id) : null,
});

const locale = usePage().props.locale;

function submit() {
    form.put(route('admin.trip-requests.update', props.tripRequest));
}

function formatPreferredMonth(value) {
    if (!value) return null;
    const [year, month] = value.split('-');
    return `${t(`trip_request.form.months.${parseInt(month)}`)} ${year}`;
}
</script>

<template>
    <Admin>
        <div class="max-w-wide mx-auto">
            <div class="grid grid-cols-1 laptop:grid-cols-3 gap-8">
                <!-- Header -->
                <div class="laptop:col-span-3 bg-white py-10 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-700">
                                {{ t('admin.trip_request.edit.title', { name: tripRequest.name }) }}
                            </h1>
                            <div class="mt-2 flex items-center gap-3">
                                <p class="text-sm text-gray-700/50">{{ tripRequest.trip?.name }}</p>
                                <TripRequestStatusBadge :status="tripRequest.status">{{ tripRequest.status_label }}</TripRequestStatusBadge>
                            </div>
                        </div>
                        <IconLink type="delete" icon="Trash2" :href="route('admin.trip-requests.destroy', tripRequest)"
                            method="delete" :showConfirm="true"
                            :prompt="t('admin.trip_request.actions.delete_confirm')"
                            v-tippy="t('admin.trip_request.actions.delete')" />
                    </div>
                </div>

                <!-- Main column -->
                <div class="laptop:col-span-2 space-y-8">
                    <!-- Request details (read-only) -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <div class="flex items-center gap-2">
                                <FileText class="h-4 w-4 text-gray-400 flex-shrink-0" />
                                <h2 class="text-lg font-semibold text-gray-700">{{ t('admin.trip_request.edit.request_details') }}</h2>
                            </div>
                        </div>
                        <dl class="divide-y divide-gray-100">
                            <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.name') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.name }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.email') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.email }}</dd>
                            </div>
                            <div v-if="tripRequest.phone" class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.phone') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.phone }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.trip') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.trip?.name ?? '-' }}</dd>
                            </div>
                            <!-- A request for a group trip: its departure, as it stands now -->
                            <template v-if="departure">
                                <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start" data-testid="request-departure">
                                    <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.departure') }}</dt>
                                    <dd class="text-sm text-gray-900 col-span-2 space-y-1">
                                        <InertiaLink :href="route('admin.departures.show', departure.id)" class="text-brand-link underline">
                                            {{ departureDate(departure.departs_on) }} – {{ departureDate(departure.returns_on) }}
                                        </InertiaLink>
                                        <p class="text-gray-500">
                                            {{ departure.status.label }} ·
                                            {{ t('admin.trip_request.edit.seats_now', { available: departure.available_seats, max: departure.max_participants }) }}
                                        </p>
                                        <p v-if="tripRequest.interest_only" data-testid="request-interest"
                                            class="inline-block rounded-full bg-brand-earth/45 px-2.5 py-0.5 text-xs font-medium text-brand-text">
                                            {{ t('admin.trip_request.interest_only') }}
                                        </p>
                                    </dd>
                                </div>
                                <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                    <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.single_room') }}</dt>
                                    <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.single_room ? t('admin.trip_request.edit.yes') : t('admin.trip_request.edit.no') }}</dd>
                                </div>
                            </template>
                            <div v-if="!departure" class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.preferred_period') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">
                                    {{ formatPreferredMonth(tripRequest.preferred_month) ?? t('admin.trip_request.edit.no_preference') }}
                                    <span v-if="tripRequest.preferred_period_note" class="block text-gray-500 mt-0.5 italic">
                                        {{ tripRequest.preferred_period_note }}
                                    </span>
                                </dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.travelers_count') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ travelersLabel }}</dd>
                            </div>
                            <div v-if="!departure" class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.departure_station') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">
                                    {{ tripRequest.departure_station }}
                                </dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-3 gap-4 items-start">
                                <dt class="text-sm font-medium text-gray-500">{{ t('admin.trip_request.edit.created_at') }}</dt>
                                <dd class="text-sm text-gray-900 col-span-2">{{ tripRequest.created_at_formatted }}</dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Notes (editable) -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700">{{ t('admin.trip_request.edit.notes_section') }}</h2>
                        </div>
                        <div class="px-6 py-5">
                            <TextArea
                                v-model="form.notes"
                                :label="t('admin.trip_request.edit.notes_label')"
                                :placeholder="t('admin.trip_request.edit.notes_placeholder')"
                                :error="form.errors.notes"
                                :rows="5" />
                        </div>
                    </section>
                </div>

                <!-- Sidebar -->
                <div class="space-y-8">
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <div class="flex items-center gap-2">
                                <Activity class="h-4 w-4 text-gray-400 flex-shrink-0" />
                                <h2 class="text-lg font-semibold text-gray-700">{{ t('admin.trip_request.edit.status_section') }}</h2>
                            </div>
                        </div>
                        <div class="px-6 py-5">
                            <Select
                                v-model="form.status"
                                :label="t('admin.trip_request.edit.status_label')"
                                :placeholder="t('admin.trip_request.edit.status_placeholder')"
                                :options="statusOptions"
                                :error="form.errors.status" />
                        </div>
                    </section>

                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <div class="flex items-center gap-2">
                                <Calculator class="h-4 w-4 text-gray-400 flex-shrink-0" />
                                <h2 class="text-lg font-semibold text-gray-700">{{ t('admin.trip_request.edit.calculations_section') }}</h2>
                            </div>
                        </div>
                        <div class="px-6 py-5 space-y-4">
                            <ul v-if="calculations.length" data-testid="calculations" class="space-y-2 text-sm">
                                <li v-for="calculation in calculations" :key="calculation.id" class="flex justify-between gap-4">
                                    <InertiaLink :href="route('admin.price-calculations.edit', calculation.id)"
                                        class="min-w-0 break-words text-brand-link underline">
                                        {{ calculation.title }}
                                    </InertiaLink>
                                    <span class="text-gray-900">{{ formatCents(calculation.display_price, locale) }}</span>
                                </li>
                            </ul>
                            <!-- The calculator starts with the trip and the travelers of this request -->
                            <InertiaLink data-testid="calculate-price"
                                :href="route('admin.price-calculator', { trip_request: tripRequest.id })"
                                class="flex w-full justify-center rounded-xl border-2 border-brand-primary bg-white px-6 py-3 text-sm font-bold text-brand-primary transition-colors hover:bg-brand-primary hover:text-white">
                                {{ t('admin.trip_request.edit.calculate_price') }}
                            </InertiaLink>
                        </div>
                    </section>

                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <div class="flex items-center gap-2">
                                <Link class="h-4 w-4 text-gray-400 flex-shrink-0" />
                                <h2 class="text-lg font-semibold text-gray-700">{{ t('admin.trip_request.edit.booking_section') }}</h2>
                            </div>
                        </div>
                        <div class="px-6 py-5 space-y-4">
                            <!-- Make the booking from this request: the wizard starts with what the request tells -->
                            <InertiaLink v-if="!tripRequest.booking_id" data-testid="make-booking"
                                :href="route('admin.bookings.create', { trip_request: tripRequest.id })"
                                class="flex w-full justify-center rounded-xl border-2 border-brand-primary bg-white px-6 py-3 text-sm font-bold text-brand-primary transition-colors hover:bg-brand-primary hover:text-white">
                                {{ t('admin.trip_request.edit.make_booking') }}
                            </InertiaLink>
                            <InertiaLink v-else :href="route('admin.bookings.show', tripRequest.booking_id)"
                                data-testid="view-booking" class="block text-sm text-brand-link underline">
                                {{ t('admin.trip_request.edit.view_booking') }}
                            </InertiaLink>
                            <Select
                                v-model="form.booking_id"
                                :label="t('admin.trip_request.edit.booking_label')"
                                :placeholder="t('admin.trip_request.edit.booking_placeholder')"
                                :options="bookingOptions"
                                :clearable="true"
                                :error="form.errors.booking_id" />
                        </div>
                    </section>

                    <Button @click="submit" :disabled="form.processing" class="w-full">
                        {{ form.processing ? t('admin.trip_request.edit.submit_processing') : t('admin.trip_request.edit.submit') }}
                    </Button>
                </div>
            </div>
        </div>
    </Admin>
</template>
