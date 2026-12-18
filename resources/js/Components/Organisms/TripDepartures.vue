<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { ArrowRight, CalendarDays, MessageCircle, ShieldCheck } from '@lucide/vue';
import { formatCents } from '@/Support/money.js';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

// The departures of a group trip a visitor can request a place on, each with its dates, price and how certain it is.
const props = defineProps({
    // Shape: [{ id, departs_on, returns_on, duration_in_days, price_per_person, single_supplement, availability,
    // seats_left, is_guaranteed, min_participants, decision_date }], see App\Services\DepartureListing. Amounts in
    // cents, availability 'available', 'few_seats' or 'full'.
    departures: { type: Array, default: () => [] },
    // Shape: { total, items: { [setting key]: cents } }, what a booking pays once on top of the price per person
    fees: { type: Object, default: () => ({ total: 0, items: {} }) },
    // Filled in in the message of a question about a departure, with its period
    tripName: { type: String, default: null },
});

// The departure a visitor asks a place on; for a full one that is interest in a place that comes free
defineEmits(['request']);

// The locale of the site, which the app keeps in step with the server
const { t, locale } = useI18n();

const toDate = (value) => new Date(`${value}T00:00:00`);
const day = (value, options) => new Intl.DateTimeFormat(locale.value, options).format(toDate(value));

// "za 20 juni – vr 26 juni 2027": the year once, at the end. Read out instead of the date tile.
const period = (departure) => `${day(departure.departs_on, { weekday: 'short', day: 'numeric', month: 'long' })} – ${day(departure.returns_on, { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' })}`;
const longDate = (value) => day(value, { day: 'numeric', month: 'long', year: 'numeric' });
const money = (cents) => formatCents(cents, locale.value).replace(/,00$/, '');

// "9–11 april 2027", "30 april – 2 mei 2027" or "30 december 2026 – 2 januari 2027": the period in one short go
function shortPeriod({ departs_on: start, returns_on: end }) {
    const [from, to] = [toDate(start), toDate(end)];
    if (start === end) return longDate(start);
    if (from.getFullYear() !== to.getFullYear()) return `${longDate(start)} – ${longDate(end)}`;
    if (from.getMonth() !== to.getMonth()) return `${day(start, { day: 'numeric', month: 'long' })} – ${longDate(end)}`;

    return `${from.getDate()}–${longDate(end)}`;
}

// The start of a question about a departure, for the visitor to finish: the trip and the period, with what is
// uncertain or scarce about it. One sentence, ending on a colon and a space so the visitor types on from there. The
// space is added here: vue-i18n trims it off a plural form.
function departureMessage(departure) {
    if (!props.tripName) return null;

    const values = { trip: props.tripName, period: shortPeriod(departure) };
    if (!departure.is_guaranteed) {
        return `${t('socials.departure_message_minimum', { ...values, min: departure.min_participants })} `;
    }
    if (departure.availability === 'few_seats') {
        return `${t('socials.departure_message_seats', { ...values, count: departure.seats_left }, departure.seats_left)} `;
    }

    return `${t('socials.departure_message', values)} `;
}

// The date tile: "vr – zo", "5–7", and the month with the year in full ("februari 2027") and short ("feb 2027").
// A departure across months names both months short; across years both years too.
function tile({ departs_on: start, returns_on: end }) {
    const [from, to] = [toDate(start), toDate(end)];
    const sameDay = start === end;
    const sameYear = from.getFullYear() === to.getFullYear();
    const sameMonth = sameYear && from.getMonth() === to.getMonth();
    const range = (format) => sameDay ? format(start) : `${format(start)} – ${format(end)}`;

    let months;
    if (sameMonth) {
        months = {
            long: day(start, { month: 'long', year: 'numeric' }),
            short: day(start, { month: 'short', year: 'numeric' }),
        };
    } else {
        const short = sameYear
            ? `${day(start, { month: 'short' })} – ${day(end, { month: 'short', year: 'numeric' })}`
            : `${day(start, { month: 'short', year: 'numeric' })} – ${day(end, { month: 'short', year: 'numeric' })}`;
        months = { long: short, short };
    }

    return {
        weekdays: range((value) => day(value, { weekday: 'short' })),
        days: sameDay ? `${from.getDate()}` : `${from.getDate()}–${to.getDate()}`,
        months,
    };
}

const tiles = computed(() => Object.fromEntries(props.departures.map((departure) => [departure.id, tile(departure)])));

const feeItems = computed(() => Object.entries(props.fees.items ?? {})
    .map(([key, cents]) => `${t(`booking_steps.overview.${key}`).toLowerCase()} ${money(cents)}`)
    .join(', '));
</script>

<template>
    <!-- The target of "Kies een vertrekdatum" on the trip page: kept clear of the sticky header (header-height in
         tailwind.config.js), and the heading takes the focus once the page is there -->
    <section id="departure-dates" aria-labelledby="trip-departures-heading"
        class="scroll-mt-[calc(theme(header-height.laptop)+16px)] rounded-[28px] bg-white p-5 tablet:p-12">
        <p class="text-[13px] uppercase tracking-[0.12em] text-brand-light">{{ $t('trip_show.departures.eyebrow') }}</p>
        <h2 id="trip-departures-heading" tabindex="-1"
            class="mt-1 rounded text-[36px] leading-tight font-semibold text-brand-primary focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-primary">
            {{ $t('trip_show.departures.title') }}
        </h2>

        <p v-if="departures.length === 0" class="mt-4 text-base text-brand-text leading-relaxed" data-testid="no-departures">
            {{ $t('trip_show.departures.none') }}
        </p>

        <template v-else>
            <!-- The rows follow the width of the list, not of the screen: the card is narrow beside the sidebar on
                 laptops. From 40rem a row lays out as tile | price and status | action, below that it stacks. Each
                 departure comes into view on its own. -->
            <ul class="mt-8 space-y-4 [container-type:inline-size]">
                <li v-for="departure in departures" :key="departure.id" v-reveal :data-testid="`departure-${departure.id}`"
                    class="grid grid-cols-[auto_minmax(0,1fr)] gap-4 rounded-[20px] p-4 [@container(min-width:40rem)]:grid-cols-[auto_minmax(0,1fr)_auto] [@container(min-width:40rem)]:gap-x-7 [@container(min-width:40rem)]:gap-y-2 [@container(min-width:40rem)]:rounded-[22px] [@container(min-width:40rem)]:p-5"
                    :class="departure.availability === 'full' ? 'bg-white border-[1.5px] border-dashed border-brand-earth' : 'bg-brand-secondary'">
                    <h3 class="sr-only">{{ period(departure) }}</h3>

                    <!-- Date tile: a visual summary of the period, which the heading above reads out in full -->
                    <div aria-hidden="true"
                        class="col-start-1 row-start-1 self-center flex w-24 flex-col items-center justify-center rounded-2xl px-2 py-3 text-center [@container(min-width:40rem)]:row-span-2 [@container(min-width:40rem)]:w-32"
                        :class="departure.availability === 'full' ? 'bg-brand-secondary text-brand-light' : 'bg-brand-primary text-white'">
                        <span class="text-xs uppercase tracking-[0.08em]">{{ tiles[departure.id].weekdays }}</span>
                        <span class="mt-1 whitespace-nowrap font-display text-[28px] leading-none font-semibold [@container(min-width:40rem)]:text-[38px]">
                            {{ tiles[departure.id].days }}
                        </span>
                        <span class="mt-1.5 text-[13px] leading-snug [@container(min-width:40rem)]:hidden">{{ tiles[departure.id].months.short }}</span>
                        <span class="mt-1.5 hidden text-[13px] leading-snug [@container(min-width:40rem)]:inline">{{ tiles[departure.id].months.long }}</span>
                    </div>

                    <p v-if="departure.price_per_person !== null"
                        class="col-start-2 row-start-1 self-center flex flex-col gap-0.5 [@container(min-width:40rem)]:self-end">
                        <span class="font-display text-[28px] leading-tight font-semibold"
                            :class="departure.availability === 'full' ? 'text-brand-light' : 'text-brand-text'">
                            {{ money(departure.price_per_person) }}
                        </span>
                        {{ ' ' }}
                        <span class="text-sm text-brand-light">
                            <!-- Breaks between the two parts; inside the supplement only when a stacked row is too narrow -->
                            <span class="whitespace-nowrap">{{ $t('trip_show.departures.per_person') }}<template v-if="departure.single_supplement"> ·</template></span>
                            <template v-if="departure.single_supplement">
                                {{ ' ' }}<span class="[@container(min-width:40rem)]:whitespace-nowrap">{{ $t('trip_show.departures.single_supplement', { price: money(departure.single_supplement) }) }}</span>
                            </template>
                        </span>
                    </p>

                    <!-- How certain the departure is: guaranteed, or from how many participants and by when. In a wide row
                         its last line shares a baseline with the question beside it, which keeps this block at the top
                         of its row. -->
                    <div class="col-span-2 row-start-2 space-y-1.5 [@container(min-width:40rem)]:col-span-1 [@container(min-width:40rem)]:col-start-2 [@container(min-width:40rem)]:[align-self:last_baseline]">
                        <p v-if="departure.is_guaranteed" data-testid="guaranteed"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#e6f0dc] px-3 py-1 text-sm font-medium text-[#36581f]">
                            <ShieldCheck class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ $t('trip_show.departures.guaranteed') }}
                        </p>
                        <div v-else class="flex items-start gap-2 text-sm leading-relaxed text-brand-light">
                            <CalendarDays class="mt-[3px] h-4 w-4 shrink-0" aria-hidden="true" />
                            <p data-testid="minimum">
                                {{ $t('trip_show.departures.minimum', { min: departure.min_participants }) }}
                                <template v-if="departure.decision_date">
                                    {{ $t('trip_show.departures.decision', { date: longDate(departure.decision_date) }) }}
                                </template>
                            </p>
                        </div>

                        <p v-if="departure.availability === 'few_seats'" class="text-sm text-brand-text" data-testid="seats-left">
                            {{ $t('trip_show.departures.seats_left', { count: departure.seats_left }) }}
                        </p>
                    </div>

                    <!-- A wide row places the request button and the question in the grid itself (contents): the button
                         beside the price, the question beside the last line of the status -->
                    <div :class="{ 'border-t border-brand-earth/60 pt-[14px] [@container(min-width:40rem)]:contents': departure.availability !== 'full' }"
                        class="col-span-2 row-start-3 [@container(min-width:40rem)]:col-span-1 [@container(min-width:40rem)]:col-start-3 [@container(min-width:40rem)]:row-start-1 [@container(min-width:40rem)]:row-span-2 [@container(min-width:40rem)]:self-center">
                        <div v-if="departure.availability === 'full'"
                            class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 [@container(min-width:40rem)]:flex-col [@container(min-width:40rem)]:items-end [@container(min-width:40rem)]:text-right">
                            <p class="text-[15px] font-semibold text-brand-text" data-testid="full">
                                {{ $t('trip_show.departures.full') }}
                            </p>
                            <button type="button" data-testid="interest"
                                class="rounded text-sm text-brand-primary underline underline-offset-2 hover:text-brand-text focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary"
                                @click="$emit('request', departure)">
                                {{ $t('trip_show.departures.full_interest') }}
                            </button>
                        </div>
                        <!-- Styled as the "Bekijk reis" link of the trip cards (TripCard.vue) -->
                        <button v-else type="button" data-testid="request"
                            class="group flex min-h-12 w-full items-center justify-between gap-3 whitespace-nowrap rounded-full text-base font-semibold text-brand-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary [@container(min-width:40rem)]:col-start-3 [@container(min-width:40rem)]:row-start-1 [@container(min-width:40rem)]:w-auto [@container(min-width:40rem)]:self-end"
                            @click="$emit('request', departure)">
                            {{ $t('trip_show.departures.cta') }}
                            <!-- Moves a little to the right while hovering, unless the visitor prefers reduced motion -->
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-accent text-white transition-transform duration-200 motion-safe:group-hover:translate-x-[3px]"
                                aria-hidden="true">
                                <ArrowRight class="h-4 w-4" />
                            </span>
                        </button>
                        <!-- A question about this departure: small below the button, in a wide row on the baseline of the
                             last line of the status -->
                        <MessageMenu v-if="departure.availability !== 'full'" :message="departureMessage(departure)"
                            :reference="`departure-${departure.id}`" align="right" :data-testid="`departure-question-${departure.id}`"
                            class="mt-1 text-left [@container(min-width:40rem)]:col-start-3 [@container(min-width:40rem)]:row-start-2 [@container(min-width:40rem)]:mt-0 [@container(min-width:40rem)]:[align-self:last_baseline]"
                            button-class="inline-flex items-center gap-1.5 rounded-sm text-sm text-brand-light underline-offset-2 hover:text-brand-primary hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                            <MessageCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            {{ $t('socials.message_button') }}
                        </MessageMenu>
                    </div>
                </li>
            </ul>

            <!-- What comes on top of the price per person, as it has to be clear before someone asks a place -->
            <p v-if="fees.total > 0" class="mt-8 border-t border-[#ece6da] pt-6 text-[13px] leading-relaxed text-brand-light"
                data-testid="fees">
                {{ $t('trip_show.departures.fees', { amount: money(fees.total), items: feeItems }) }}
            </p>
        </template>
    </section>
</template>
