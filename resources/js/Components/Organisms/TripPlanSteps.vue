<script setup>
import { MessageCircle } from '@lucide/vue';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';
import vvkrLogo from '@/../images/vvkr.webp';

// The plan of the story in one card: on a dark band how a request goes and the request button, on a white band what
// the price holds and the guarantee. Only the intro line differs per trip; the rest is the same for every trip.
// A group trip is requested on a fixed departure at a fixed price, so it gets texts of its own.
defineProps({
    isGroupTrip: { type: Boolean, default: false },
    // The trip's own intro line below the heading, null for the default one
    intro: { type: String, default: null },
    // Filled in in the message of "Stel eerst een vraag", so the chat starts with the trip it is about
    questionMessage: { type: String, default: null },
});

// request: an individual trip opens the request form. chooseDeparture: a group trip is requested per departure, so
// the button takes the visitor to the departures; it passes the click so the page can scroll there itself.
defineEmits(['request', 'chooseDeparture']);

const STEPS = 3;

// The request button and the question are full width until they fit next to each other
const ctaClass = 'flex w-full tablet:w-auto justify-center items-center';
</script>

<template>
    <!-- overflow-hidden gives both bands the rounded corners of the card -->
    <section aria-labelledby="trip-plan-heading"
        class="overflow-hidden rounded-[26px] shadow-[0_6px_22px_rgba(30,45,61,0.08)]">
        <!-- How a request works, and the request button -->
        <div class="bg-brand-primary px-6 pt-8 pb-7 tablet:px-9 tablet:pt-9 tablet:pb-8">
            <h2 id="trip-plan-heading" class="text-[26px] font-semibold text-white">
                {{ $t('trip_show.inquiry.title') }}
            </h2>
            <p class="mt-2 text-base leading-relaxed text-white/85">
                {{ intro ?? $t(isGroupTrip ? 'trip_show.inquiry.intro_group' : 'trip_show.inquiry.intro') }}
            </p>

            <h3 class="mt-7 mb-4 text-lg font-semibold text-white">
                {{ $t('trip_show.extra_trip_info.title') }}
            </h3>
            <!-- The numbers come from a counter on the list, not from the text -->
            <ol class="list-none space-y-3 [counter-reset:plan-step]">
                <li v-for="step in STEPS" :key="step"
                    class="flex items-start gap-3.5 [counter-increment:plan-step] before:content-[counter(plan-step)] before:flex before:flex-shrink-0 before:items-center before:justify-center before:w-[26px] before:h-[26px] before:rounded-full before:bg-brand-accent before:text-sm before:font-semibold before:text-white">
                    <!-- leading-[26px] matches the circle, so it lines up with the first line -->
                    <span class="text-base leading-[26px] text-white/95">
                        {{ isGroupTrip ? $t(`trip_show.extra_trip_info.group_steps-${step}`) : $t(`trip_show.extra_trip_info.steps-${step}`) }}
                    </span>
                </li>
            </ol>

            <!-- The request button, and a question first next to it; below tablet the question goes underneath -->
            <div class="mt-8 flex flex-col items-start gap-3 tablet:flex-row tablet:items-center tablet:gap-6">
                <Button v-if="isGroupTrip" href="#departure-dates" data-testid="choose-departure" :class="ctaClass"
                    @click="$emit('chooseDeparture', $event)">
                    {{ $t('trip_show.inquiry.cta_choose_departure') }}
                </Button>
                <Button v-else type="button" data-testid="make-request" :class="ctaClass" @click="$emit('request')">
                    {{ $t('trip_show.inquiry.cta_make_request') }}
                </Button>
                <!-- The question in the style of the one in the home hero, made for a dark surface. The card clips what
                     sticks out, so the menu opens upwards over the steps. -->
                <MessageMenu :message="questionMessage" placement="top" data-testid="ask-first" class="w-full tablet:w-auto"
                    button-class="w-full inline-flex items-center justify-center gap-2 border-2 border-white/80 hover:border-white bg-white/10 hover:bg-white/20 text-white font-bold text-base px-[26px] py-[10px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                    {{ $t('trip_show.inquiry.cta_ask_first') }}
                </MessageMenu>
            </div>
        </div>

        <!-- What the price holds and the guarantee -->
        <div class="bg-white px-6 pt-7 pb-8 tablet:px-9">
            <h3 class="mb-2 text-lg font-semibold text-brand-primary">
                Prijzen
            </h3>
            <div v-if="isGroupTrip" class="max-w-[680px] space-y-4 text-base leading-[1.8] text-brand-text" data-testid="group-prices">
                <p>{{ $t('trip_show.inquiry.prices_group_1') }}</p>
                <p>{{ $t('trip_show.inquiry.prices_group_2') }}</p>
            </div>
            <div v-else class="max-w-[680px] space-y-4 text-base leading-[1.8] text-brand-text">
                <p>
                    De getoonde prijs is een richtprijs per persoon, op basis van twee personen. Inclusief btw,
                    bijdrage garantiefonds en boekingskosten. Wat je uiteindelijk betaalt hangt af van wanneer
                    je gaat en met hoeveel personen je reist.
                </p>
                <p>
                    Treinkaartjes worden meestal duurder naarmate de vertrekdatum nadert. Vroeg boeken geeft je
                    de meeste keuze in vertrektijden, en vaak de beste prijs.
                </p>
            </div>

            <!-- Payment guarantee: the notice is prescribed by STO Garant, keep its wording as it is -->
            <div class="mt-6 flex items-start gap-3 rounded-2xl bg-brand-primary/5 px-6 py-5" data-testid="sto-notice">
                <!-- STO Garant's own mark, which visitors recognise sooner than a generic shield -->
                <StoSmall class="w-9 h-9 flex-shrink-0" aria-hidden="true" />
                <div class="flex-1 min-w-0">
                    <h3 class="mb-1 text-base font-semibold text-brand-text">
                        Betalingsgarantie via STO Garant
                    </h3>
                    <p class="text-[15px] text-brand-text leading-relaxed">
                        Dit aanbod valt onder de garantie van STO Garant. U kunt de voorwaarden van deze
                        garantieregeling vinden op de website van STO Garant <a class="text-brand-link underline"
                            target="_blank" rel="noopener noreferrer"
                            aria-label="STO Garant - STO Garant Garantieregeling voor pakketreizen"
                            href="https://www.sto-garant.nl/downloads">(www.sto-garant.nl/downloads)</a>
                    </p>
                </div>
            </div>

            <!-- The trade association, next to the guarantee where a visitor weighs whether to request -->
            <div class="mt-4 flex items-center gap-3 px-6" data-testid="vvkr-member">
                <img :src="vvkrLogo" width="240" height="149" alt="" class="h-7 w-auto flex-shrink-0" loading="lazy"
                    aria-hidden="true">
                <i18n-t keypath="trip_show.inquiry.vvkr_member" tag="p" class="text-[15px] text-brand-text leading-relaxed">
                    <template #link>
                        <DefaultLink :href="route('vvkr')" class="text-[15px]">VvKR</DefaultLink>
                    </template>
                </i18n-t>
            </div>
        </div>
    </section>
</template>
