<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { formatCents } from '@/Support/money.js';

const props = defineProps({
    // The saved calculation the quote is made from, prices in cents
    calculation: { type: Object, required: true },
    // The request the calculation is for, which holds the name of the customer: { id, name }, or null
    tripRequest: { type: Object, default: null },
    // What the quote tells besides the price, dates as 'yyyy-mm-dd'
    quote: { type: Object, required: true },
    // The booking there is already and why none can be made: { id, refusal }, both null when one can. Null until the
    // quote is saved
    booking: { type: Object, default: null },
});

const form = useForm({ ...props.quote });

const locale = usePage().props.locale;

// The PDF is made from what is saved, so it is saved first
function saveAndDownload() {
    form.put(route('admin.price-calculations.quote.update', props.calculation.id), {
        preserveScroll: true,
        preserveState: 'errors',
        onSuccess: () => {
            window.location.href = route('admin.price-calculations.quote.pdf', props.calculation.id);
        },
        onError: (errors) =>
            document.getElementById(Object.keys(errors)[0])?.scrollIntoView({ behavior: 'smooth', block: 'center' }),
    });
}
</script>

<template>
    <Admin>
        <div class="max-w-wide mx-auto space-y-8">
            <div class="bg-white py-10">
                <h1 class="text-3xl font-bold text-gray-700">{{ $t('admin.price_calculator.quote.title') }}</h1>
                <p class="mt-1 text-sm text-gray-700/50 break-words">
                    {{ $t('admin.price_calculator.quote.subtitle', { title: calculation.title }) }}
                    <Link :href="route('admin.price-calculations.edit', calculation.id)" class="ml-1 text-brand-link underline">
                        {{ $t('admin.price_calculator.quote.view_calculation') }}
                    </Link>
                </p>
            </div>

            <p v-if="tripRequest" data-testid="linked-request"
                class="text-sm text-brand-text bg-brand-secondary/60 border border-brand-primary/10 rounded-lg px-4 py-3">
                {{ $t('admin.price_calculator.quote.for_request', { name: tripRequest.name }) }}
                <Link :href="route('admin.trip-requests.edit', tripRequest.id)" class="ml-1 text-brand-link underline">
                    {{ $t('admin.price_calculator.view_request') }}
                </Link>
            </p>

            <form class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 laptop:p-6 space-y-6"
                @submit.prevent="saveAndDownload">
                <dl class="space-y-2 p-4 rounded-lg bg-brand-secondary/60">
                    <div class="flex items-center justify-between gap-4 text-lg">
                        <dt class="font-semibold text-brand-primary">{{ $t('admin.price_calculator.quote.price') }}</dt>
                        <dd class="font-bold text-brand-primary" data-testid="price">{{ formatCents(calculation.price, locale) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-brand-text/70">{{ $t('admin.price_calculator.price_per_person') }}</dt>
                        <dd class="font-bold text-brand-primary">{{ formatCents(calculation.price_per_person, locale) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-brand-text/70">{{ $t('admin.price_calculator.travelers') }}</dt>
                        <dd class="font-bold text-brand-primary">{{ calculation.travelers }}</dd>
                    </div>
                </dl>

                <Input v-if="!tripRequest" type="text" name="customer_name" v-model="form.customer_name"
                    :label="$t('admin.price_calculator.quote.customer_name')" :feedback="form.errors.customer_name" />
                <Input type="text" name="trip_name" v-model="form.trip_name" :required="true"
                    :label="$t('admin.price_calculator.quote.trip_name')" :feedback="form.errors.trip_name" />

                <div class="grid grid-cols-1 tablet:grid-cols-3 items-start gap-4">
                    <Input type="date" name="departure_date" v-model="form.departure_date" :required="true"
                        :label="$t('admin.price_calculator.quote.departure_date')" :feedback="form.errors.departure_date" />
                    <Input type="date" name="return_date" v-model="form.return_date" :required="true"
                        :min="form.departure_date" :label="$t('admin.price_calculator.quote.return_date')"
                        :feedback="form.errors.return_date" />
                    <Input type="date" name="valid_until" v-model="form.valid_until" :required="true"
                        :max="form.departure_date" :label="$t('admin.price_calculator.quote.valid_until')"
                        :feedback="form.errors.valid_until" />
                </div>

                <TextArea name="inclusions" v-model="form.inclusions" :required="true" :rows="8"
                    :label="$t('admin.price_calculator.quote.inclusions')"
                    :description="$t('admin.price_calculator.quote.inclusions_help')" :feedback="form.errors.inclusions" />

                <div class="flex flex-wrap items-center gap-4">
                    <FormSubmit type="submit" :form="form" :label="$t('admin.price_calculator.quote.save')" />
                    <p class="text-sm text-brand-text/70">{{ $t('admin.price_calculator.quote.save_help') }}</p>
                </div>
            </form>

            <div v-if="booking"
                class="flex flex-wrap items-center gap-4 bg-white rounded-lg border border-gray-200 shadow-sm p-4 laptop:p-6">
                <p v-if="booking.refusal" data-testid="booking-refusal" class="text-sm text-brand-text">
                    {{ booking.refusal }}
                    <Link v-if="booking.id" :href="route('admin.bookings.show', booking.id)" class="ml-1 text-brand-link underline">
                        {{ $t('admin.price_calculator.quote.view_booking') }}
                    </Link>
                </p>
                <!-- A booking is made from what is saved -->
                <p v-else-if="form.isDirty" class="text-sm font-medium text-status-warning">
                    {{ $t('form.footer.unsaved_changes') }}
                </p>
                <template v-else>
                    <Button color="primary" data-testid="make-booking"
                        :href="route('admin.bookings.create', { price_calculation: calculation.id })">
                        {{ $t('admin.price_calculator.quote.make_booking') }}
                    </Button>
                    <p class="text-sm text-brand-text/70">{{ $t('admin.price_calculator.quote.make_booking_help') }}</p>
                </template>
            </div>
        </div>
    </Admin>
</template>
