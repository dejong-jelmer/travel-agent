<script setup>
import { ShieldCheck } from '@lucide/vue';

// The plan of the story: how a request goes, then the request button, then what the price holds and the guarantee.
// A group trip is requested on a fixed departure at a fixed price, so it gets texts of its own.
defineProps({
    isGroupTrip: { type: Boolean, default: false },
});

// request: an individual trip opens the request form. chooseDeparture: a group trip is requested per departure, so
// the button takes the visitor to the departures; it passes the click so the page can scroll there itself.
defineEmits(['request', 'chooseDeparture']);

const STEPS = 3;
</script>

<template>
    <BaseCard aria-labelledby="trip-plan-heading">
        <h2 id="trip-plan-heading" class="text-[26px] font-semibold text-brand-primary mb-6">
            {{ $t('trip_show.inquiry.title') }}
        </h2>

        <!-- How a request works -->
        <h3 class="text-lg font-semibold text-brand-primary mb-4">
            {{ $t('trip_show.extra_trip_info.title') }}
        </h3>
        <ol class="space-y-3">
            <li v-for="step in STEPS" :key="step" class="flex items-start gap-3">
                <span
                    class="flex-shrink-0 flex items-center justify-center w-7 h-7 rounded-full bg-brand-primary/10 text-sm font-semibold text-brand-primary">
                    {{ step }}
                </span>
                <!-- leading-7 matches the 28px badge, so it lines up with the first line -->
                <span class="text-base leading-7 text-brand-text">
                    {{ isGroupTrip ? $t(`trip_show.extra_trip_info.group_steps-${step}`) : $t(`trip_show.extra_trip_info.steps-${step}`) }}
                </span>
            </li>
        </ol>

        <!-- Request button, after the steps -->
        <div class="mt-8">
            <Button v-if="isGroupTrip" href="#departure-dates" data-testid="choose-departure"
                class="flex justify-center items-center" @click="$emit('chooseDeparture', $event)">
                {{ $t('trip_show.inquiry.cta_choose_departure') }}
            </Button>
            <Button v-else @click="$emit('request')" class="flex justify-center items-center">
                {{ $t('trip_show.inquiry.cta_make_request') }}
            </Button>
        </div>

        <!-- What the price holds and the guarantee, below the button -->
        <div class="mt-8 pt-8 border-t border-brand-accent/20 space-y-6">
            <div>
                <h3 class="text-lg font-semibold text-brand-primary mb-2">
                    Prijzen
                </h3>
                <div v-if="isGroupTrip" class="space-y-4 text-base text-brand-text leading-relaxed" data-testid="group-prices">
                    <p>{{ $t('trip_show.inquiry.prices_group_1') }}</p>
                    <p>{{ $t('trip_show.inquiry.prices_group_2') }}</p>
                </div>
                <div v-else class="space-y-4 text-base text-brand-text leading-relaxed">
                    <p>
                        De getoonde prijs is een richtprijs prijs per persoon, op basis van twee personen. Inclusief btw,
                        bijdrage garantiefonds en boekingskosten. Wat je uiteindelijk betaalt hangt af van wanneer
                        je gaat en met hoeveel personen je reist.
                    </p>
                    <p>
                        Treinkaartjes worden meestal duurder naarmate de vertrekdatum nadert. Vroeg boeken geeft je
                        de meeste keuze in vertrektijden, en vaak de beste prijs.
                    </p>
                </div>
            </div>

            <!-- Payment guarantee -->
            <div class="bg-brand-subtle/10 rounded-lg border border-brand-subtle/30 p-4 tablet:p-6">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 mt-1">
                        <ShieldCheck class="w-5 h-5 text-brand-primary" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-base tablet:text-lg font-semibold text-brand-primary mb-2">
                            Betalingsgarantie via STO Garant
                        </h3>
                        <p class="text-sm tablet:text-base text-brand-text leading-relaxed">
                            Dit aanbod valt onder de garantie van STO Garant. U kunt de voorwaarden van deze
                            garantieregeling vinden op de website van STO Garant <a class="text-brand-link underline"
                                target="_blank" rel="noopener noreferrer"
                                aria-label="STO Garant - STO Garant Garantieregeling voor pakketreizen"
                                href="https://www.sto-garant.nl/downloads">(www.sto-garant.nl/downloads)</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </BaseCard>
</template>
