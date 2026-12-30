<script setup>
import { useBooking } from '@/Composables/useBooking.js';
import { useDateFormatter } from '@/Composables/useDateFormatter.js';
import { isGroupBooking, departureBookingPayload } from '@/Composables/useDeparturePrice.js';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    db_booking: Object,
    statusOptions: Object,
    paymentStatusOptions: Object,
    required: true
})

const mainBookerIndex = props.db_booking.adults?.findIndex(
    (adult) => adult.id === props.db_booking.main_booker?.id
) ?? 0;

const { booking } = useBooking(
    props.db_booking.trip,
    props.db_booking,
    mainBookerIndex,
)

const bookingReference = computed(() => props.db_booking.reference || '[No reference]')

const { toDateString } = useDateFormatter();

const toCents = (euros) => Math.round(Number(euros) * 100);

function submit() {
    // An amount that cannot be read would be saved as no amount; the message is at the field
    if ([booking.margin_amount, booking.fee_per_person, booking.final_price].some(Number.isNaN)) return;

    booking.transform((data) => isGroupBooking(data) ? departureBookingPayload(data) : ({
        ...data,
        // Only the day: a Date is sent in UTC, where it can still be the day before
        return_date: data.return_date ? toDateString(data.return_date) : null,
        cost_items: (data.cost_items ?? []).map((item, index) => ({
            category: item.category,
            label: item.label,
            amount_per_person: toCents(item.amount_per_person),
            quantity: Number(item.quantity),
            outside_margin: !!item.outside_margin,
            sort_order: index,
        })),
        margin_amount: toCents(data.margin_amount),
        fee_per_person: toCents(data.fee_per_person),
        final_price:
            data.final_price === null || data.final_price === ''
                ? null
                : toCents(data.final_price),
    })).put(route("admin.bookings.update", props.db_booking));
}
</script>

<template>
    <Admin>
        <div class="max-w-wide mx-auto">
            <div class="grid grid-cols-1 laptop:grid-cols-3 gap-8">
                <div class="laptop:col-span-3 bg-white py-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-700">
                                {{ $t('admin.booking.edit.booking', { "reference": bookingReference }) }}
                            </h1>
                            <p class="mt-1 text-sm text-gray-700/50">
                                {{ db_booking.trip?.name || '[No trip]' }}
                            </p>
                        </div>
                        <div class="flex space-x-2">
                            <IconLink type="delete" icon="Trash2" v-tippy="$t('admin.booking.actions.delete')"
                                :href="route('admin.bookings.destroy', db_booking.id)" :showConfirm="true"
                                :prompt="$t('admin.booking.actions.delete_confirm')" />
                        </div>
                    </div>
                </div>

                <!-- Booking Section -->
                <div class="laptop:col-span-2 space-y-8">
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700">{{ $t('admin.booking.show.details') }}</h2>
                            <p class="mt-1 text-sm text-gray-700/30">{{ $t('admin.booking.show.info') }}</p>
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="text-sm font-medium text-gray-700">{{ $t('admin.booking.show.reference')
                                    }}</label>
                                <p class="mt-1 text-gray-900">{{ bookingReference }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-700">{{ $t('admin.booking.show.trip')
                                    }}</label>
                                <p class="mt-1 text-gray-900">{{ db_booking.trip?.name || '[No trip]' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-700">{{
                                    $t('admin.booking.show.departure_date') }}</label>
                                <p class="mt-1 text-gray-900">{{ db_booking.departure_date_formatted || '[No date]' }}</p>
                            </div>
                            <!-- A booking on a departure keeps the dates of the departure -->
                            <div v-if="db_booking.departure_id">
                                <label class="text-sm font-medium text-gray-700">{{ $t('admin.booking.show.return_date') }}</label>
                                <p class="mt-1 text-gray-900">{{ db_booking.return_date_formatted || '[No date]' }}</p>
                                <Link :href="route('admin.departures.show', db_booking.departure_id)" class="mt-1 inline-block text-sm text-brand-link underline">
                                    {{ $t('admin.booking.show.departure_link') }}
                                </Link>
                            </div>
                            <div v-else>
                                <Label class="text-brand-text" forField="return_date">{{ $t('admin.booking.edit.return_date') }}</Label>
                                <DatePicker v-model="booking.return_date"
                                    :min-date="db_booking.departure_date"
                                    :feedback="booking.errors.return_date" />
                            </div>
                            <div>
                                <TextArea v-model="booking.internal_notes" name="internal_notes"
                                    :label="$t('admin.booking.edit.internal_notes_label')"
                                    :placeholder="$t('admin.booking.edit.internal_notes_placeholder')"
                                    :rows="4"
                                    :feedback="booking.errors.internal_notes" />
                            </div>
                        </div>
                    </section>
                    <!-- Contact Section -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700"> {{ $t('admin.booking.show.contact') }}</h2>
                            <p class="mt-1 text-sm text-gray-700/30">{{ $t('admin.booking.edit.edit_contact') }}</p>
                        </div>
                        <div class="p-6">
                            <Contact :booking="booking" />
                        </div>
                    </section>

                    <!-- Travelers Section -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700"> {{ $t('admin.booking.edit.travelers') }}
                            </h2>
                            <p class="mt-1 text-sm text-gray-700/30">{{ $t('admin.booking.edit.edit_travelers') }}</p>
                        </div>
                        <div class="p-6 space-y-6">
                            <Traveler :booking="booking" type="adults" label="Volwassene" :readonly="true" />
                            <Traveler :booking="booking" type="children" label="Kind" :readonly="true" />
                        </div>
                    </section>

                    <!-- Price Section -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700">{{ $t('booking_step_labels.price') }}</h2>
                            <p class="mt-1 text-sm text-gray-700/30">{{ $t('admin.booking.show.pricing.subtitle') }}</p>
                        </div>
                        <div class="p-6">
                            <Price :booking="booking" />
                        </div>
                    </section>
                </div>

                <!-- Status -->
                <div class="laptop:col-start-3 space-y-8">
                    <!-- Status Section -->
                    <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 bg-white px-6 py-4">
                            <h2 class="text-lg font-semibold text-gray-700">{{ $t('admin.booking.show.booking_status') }}</h2>
                            <p class="mt-1 text-sm text-gray-700/30">{{ $t('admin.booking.edit.edit_booking_status') }}</p>
                        </div>
                        <div class="p-6 space-y-4">
                            <Select v-model="booking.status" name="status"
                                :label="$t('admin.booking.edit.booking_status_label')" :options="statusOptions"
                                :placeholder="$t('admin.booking.edit.booking_status_placeholder')" />
                            <Select v-model="booking.payment_status" name="payment_status"
                                :label="$t('admin.booking.edit.payment_status_label')" :options="paymentStatusOptions"
                                :placeholder="$t('admin.booking.edit.payment_status_placeholder')" />
                        </div>
                    </section>
                </div>
            </div>

            <!-- Footer Actions -->
            <FormFooter :form="booking" :label="$t('admin.booking.submit.edit')" @submit="submit()" />
        </div>
    </Admin>
</template>
