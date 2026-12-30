<script setup>
import { computed, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Price from '@/Components/Organisms/BookingSteps/Price.vue';
import { toCents, useBookingPrice } from '@/Composables/useBookingPrice.js';
import { priceInsights } from '@/Support/bookingPrice.js';
import { formatCents } from '@/Support/money.js';

const DEFAULT_ADULTS = 2;

// The props are also read from the page by the price step itself
const props = defineProps({
    cost_categories: { type: Array, required: true },
    default_margin_basis_points: { type: Number, required: true },
    default_margin_amount: { type: Number, default: null },
    default_fee_per_person: { type: Number, default: null },
    // Those of a saved calculation are the ones it was made with
    fees_and_funds: { type: Object, required: true },
    // Shape: [{ id, name }], ids as strings
    tripOptions: { type: Array, required: true },
    requestOptions: { type: Array, required: true },
    // The columns of a saved calculation, amounts in cents; null for a new one
    savedCalculation: { type: Object, default: null },
    // The request a new calculation is made for: { id, trip_id, travelers_count }, or null
    fromRequest: { type: Object, default: null },
});

const { t } = useI18n();

const toEuros = (cents) => (cents === null ? null : cents / 100);
const toCentsOrNull = (euros) => (euros === null || euros === '' ? null : toCents(euros));

const saved = props.savedCalculation;
const adults = saved?.adults ?? props.fromRequest?.travelers_count ?? DEFAULT_ADULTS;
const tripId = String(saved?.trip_id ?? props.fromRequest?.trip_id ?? '');

// The fields of the booking form that the price step works on, amounts in euros, and what is saved with them
const calculation = useForm({
    participants: { adults, children: saved?.children ?? 0 },
    cost_items: saved
        ? saved.cost_items.map((item) => ({ ...item, amount_per_person: toEuros(item.amount_per_person) }))
        : [{
            category: props.cost_categories[0]?.id ?? 'train',
            label: '',
            amount_per_person: null,
            quantity: adults,
            outside_margin: false,
        }],
    margin_percentage: (saved ? saved.margin_basis_points : props.default_margin_basis_points) / 100,
    margin_amount: toEuros(saved ? saved.margin_amount : props.default_margin_amount),
    fee_per_person: toEuros(saved ? saved.fee_per_person : props.default_fee_per_person),
    final_price: toEuros(saved ? saved.final_price : null),
    // The part of the trip within the EU, in percent: only that part of the margin is taxed
    eu_percentage: saved?.eu_percentage ?? 100,
    title: saved?.title ?? '',
    // A trip that is deleted since is no longer among the options
    trip_id: props.tripOptions.some((trip) => trip.id === tripId) ? tripId : '',
    trip_request_id: String(saved?.trip_request_id ?? props.fromRequest?.id ?? ''),
});

const travelers = computed(() =>
    Number(calculation.participants.adults) + Number(calculation.participants.children));

// The quantity of a cost item follows the number of travelers, until it is changed by hand
watch(travelers, (count) => {
    calculation.cost_items
        .filter((item) => !item.has_own_quantity)
        .forEach((item) => { item.quantity = count; });
});

const { displayPriceCents, totalCostCents, costOutsideMarginCents } = useBookingPrice(
    calculation,
    computed(() => props.fees_and_funds),
);

const insights = computed(() => priceInsights({
    priceCents: displayPriceCents.value,
    totalCostCents: totalCostCents.value,
    costOutsideMarginCents: costOutsideMarginCents.value,
    feesAndFunds: props.fees_and_funds,
    travelers: travelers.value,
    // An emptied field means the default, not a trip outside the EU
    euPercentage: calculation.eu_percentage === '' ? 100 : calculation.eu_percentage,
}));

const locale = usePage().props.locale;
const fmt = (cents) => formatCents(cents, locale);
const fmtPercentage = (percentage) =>
    new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }).format(percentage);

const tripSelectOptions = computed(() => [
    { id: '', name: t('admin.price_calculator.no_trip') },
    ...props.tripOptions,
]);
const requestSelectOptions = computed(() => [
    { id: '', name: t('admin.price_calculator.no_request') },
    ...props.requestOptions,
]);
const linkedRequest = computed(() =>
    props.requestOptions.find((request) => request.id === calculation.trip_request_id));

// The button is at the bottom, so the field with an error can be off screen
const scrollToField = (name) =>
    document.getElementById(name)?.scrollIntoView({ behavior: 'smooth', block: 'center' });

function submit(method, url, title = calculation.title) {
    // An amount that cannot be read would be saved as no amount; the message is at the field
    const unreadable = ['margin_amount', 'fee_per_person', 'final_price'].find((name) => Number.isNaN(calculation[name]));
    if (unreadable) {
        scrollToField(unreadable);
        return;
    }

    calculation.transform(({ participants, ...data }) => ({
        ...data,
        ...participants,
        title,
        cost_items: data.cost_items.map((item) => ({ ...item, amount_per_person: toCents(item.amount_per_person) })),
        margin_amount: toCentsOrNull(data.margin_amount),
        fee_per_person: toCentsOrNull(data.fee_per_person),
        final_price: toCentsOrNull(data.final_price),
    }))[method](url, {
        preserveScroll: true,
        preserveState: 'errors',
        onError: (errors) => scrollToField(Object.keys(errors)[0]),
    });
}

function save() {
    if (saved) {
        submit('put', route('admin.price-calculations.update', saved.id));
    } else {
        submit('post', route('admin.price-calculations.store'));
    }
}

// Saves what is on the page as a new calculation; the saved one stays as it was
function saveAsCopy() {
    const { title } = calculation;

    submit('post', route('admin.price-calculations.store'),
        title === saved.title ? t('admin.price_calculator.copy_title', { title }) : title);
}
</script>

<template>
    <Admin>
        <div class="max-w-wide mx-auto space-y-8">
            <div class="flex items-center justify-between gap-4 bg-white py-10">
                <div class="min-w-0">
                    <h1 class="text-3xl font-bold text-gray-700 break-words">
                        {{ savedCalculation?.title ?? $t('admin.price_calculator.title') }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-700/50">
                        {{ savedCalculation
                            ? $t('admin.price_calculator.saved_subtitle', { date: savedCalculation.created_at_formatted })
                            : $t('admin.price_calculator.subtitle') }}
                    </p>
                </div>
                <IconLink v-if="savedCalculation" type="delete" icon="Trash2" method="delete"
                    :href="route('admin.price-calculations.destroy', savedCalculation.id)" :showConfirm="true"
                    :prompt="$t('admin.price_calculator.actions.delete_confirm')"
                    v-tippy="$t('admin.price_calculator.actions.delete')" />
            </div>

            <p v-if="linkedRequest" data-testid="linked-request"
                class="text-sm text-brand-text bg-brand-secondary/60 border border-brand-primary/10 rounded-lg px-4 py-3">
                {{ $t('admin.price_calculator.for_request', { name: linkedRequest.name }) }}
                <Link :href="route('admin.trip-requests.edit', linkedRequest.id)" class="ml-1 text-brand-link underline">
                    {{ $t('admin.price_calculator.view_request') }}
                </Link>
            </p>

            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 laptop:p-6 space-y-6">
                <section class="space-y-4 p-4 border rounded-lg">
                    <h2 class="text-base font-bold text-brand-primary">{{ $t('admin.price_calculator.travelers') }}</h2>
                    <div class="grid grid-cols-2 gap-4 tablet:max-w-md">
                        <Input type="number" name="adults" :label="$t('admin.price_calculator.adults')"
                            v-model="calculation.participants.adults" min="1" step="1"
                            :feedback="calculation.errors.adults" />
                        <Input type="number" name="children" :label="$t('admin.price_calculator.children')"
                            v-model="calculation.participants.children" min="0" step="1"
                            :feedback="calculation.errors.children" />
                    </div>
                </section>

                <Price :booking="calculation" :new-item-quantity="travelers"
                    @quantity-changed="(item) => { item.has_own_quantity = true }" />

                <section class="space-y-2 p-4 border rounded-lg">
                    <div class="tablet:max-w-xs">
                        <Input type="number" name="eu_percentage" :label="$t('admin.price_calculator.eu_percentage')"
                            v-model="calculation.eu_percentage" min="0" max="100" step="5"
                            :feedback="calculation.errors.eu_percentage" />
                    </div>
                    <p class="text-xs text-brand-text/70">{{ $t('admin.price_calculator.eu_percentage_help') }}</p>
                </section>

                <dl class="space-y-2 p-4 rounded-lg bg-brand-secondary/60">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="font-semibold text-brand-primary">{{ $t('admin.price_calculator.price_per_person') }}</dt>
                        <dd class="font-bold text-brand-primary" data-testid="price-per-person">
                            {{ insights.pricePerPersonCents === null ? '–' : fmt(insights.pricePerPersonCents) }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-brand-text/70">{{ $t('admin.price_calculator.remaining_margin') }}</dt>
                        <dd class="font-bold" data-testid="remaining-margin"
                            :class="insights.marginCents < 0 ? 'text-status-error' : 'text-brand-primary'">
                            {{ fmt(insights.marginCents) }}
                            <template v-if="insights.marginPercentage !== null">({{ fmtPercentage(insights.marginPercentage) }}%)</template>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-brand-text/70">{{ $t('admin.price_calculator.vat') }}</dt>
                        <dd class="font-bold text-brand-primary" data-testid="vat">{{ fmt(insights.vatCents) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-2 border-t border-brand-subtle/20 text-lg">
                        <dt class="font-semibold text-brand-primary">{{ $t('admin.price_calculator.profit') }}</dt>
                        <dd class="font-bold" data-testid="profit"
                            :class="insights.profitCents < 0 ? 'text-status-error' : 'text-brand-primary'">
                            {{ fmt(insights.profitCents) }}
                        </dd>
                    </div>
                </dl>

                <div class="space-y-1 text-xs text-brand-text/70">
                    <p>{{ $t('admin.price_calculator.remaining_margin_help') }}</p>
                    <p>{{ $t('admin.price_calculator.vat_help') }}</p>
                    <p>{{ $t('admin.price_calculator.profit_help') }}</p>
                </div>

                <section class="space-y-4 p-4 border rounded-lg">
                    <h2 class="text-base font-bold text-brand-primary">{{ $t('admin.price_calculator.save_heading') }}</h2>
                    <Input type="text" name="title" :label="$t('admin.price_calculator.title_label')" :required="true"
                        v-model="calculation.title" :placeholder="$t('admin.price_calculator.title_placeholder')"
                        :feedback="calculation.errors.title" />
                    <div class="grid grid-cols-1 tablet:grid-cols-2 gap-4">
                        <Select name="trip_id" :label="$t('admin.price_calculator.trip_label')"
                            v-model="calculation.trip_id" :options="tripSelectOptions"
                            :feedback="calculation.errors.trip_id" />
                        <Select name="trip_request_id" :label="$t('admin.price_calculator.request_label')"
                            v-model="calculation.trip_request_id" :options="requestSelectOptions"
                            :feedback="calculation.errors.trip_request_id" />
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <FormSubmit :form="calculation" :label="$t('admin.price_calculator.save')" @click="save" />
                        <Button v-if="savedCalculation" type="button" color="primary" :disabled="calculation.processing"
                            @click="saveAsCopy">
                            {{ $t('admin.price_calculator.save_as_copy') }}
                        </Button>
                        <!-- A quote is made from what is saved -->
                        <Button v-if="savedCalculation && !calculation.isDirty" data-testid="make-quote"
                            :href="route('admin.price-calculations.quote.edit', savedCalculation.id)">
                            {{ $t('admin.price_calculator.quote.make') }}
                        </Button>
                        <p v-if="savedCalculation && calculation.isDirty" class="text-sm font-medium text-status-warning">
                            {{ $t('form.footer.unsaved_changes') }}
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </Admin>
</template>
