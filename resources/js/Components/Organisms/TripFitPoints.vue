<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

// The "past deze reis bij je" block: who the trip suits next to who it suits less, as a pair rather than a warning, and
// the closing line: the trip's own, or else the default one. The texts come from the trip (see
// TripController::fitPoints()); without any point the block is left out.
const props = defineProps({
    fits: { type: Array, default: () => [] },
    doesNotFit: { type: Array, default: () => [] },
    closingLine: { type: String, default: '' },
});

// The cards that have points: with one list empty, the other takes the full width
const cards = computed(() => [
    { key: 'fits', heading: t('trip_show.fit.fits'), points: props.fits, background: 'bg-brand-primary/10' },
    { key: 'does_not_fit', heading: t('trip_show.fit.does_not_fit'), points: props.doesNotFit, background: 'bg-brand-secondary' },
].filter(card => card.points.length));
</script>

<template>
    <section v-if="cards.length" aria-labelledby="trip-fit-heading">
        <p id="trip-fit-heading" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ t('trip_show.fit.eyebrow') }}
        </p>

        <!-- Side by side while the column holds two cards of 280px, stacked below; the row stretches them to the same
             height. The discs hang outside the text, so a point that wraps lines up under its own first word. -->
        <div class="flex flex-wrap gap-5">
            <div v-for="card in cards" :key="card.key" class="flex-[1_1_280px] rounded-[22px] p-7" :class="card.background">
                <h3 class="mb-3 text-[20px] leading-tight text-brand-primary">{{ card.heading }}</h3>
                <ul class="list-outside list-disc pl-5 marker:text-brand-accent">
                    <li v-for="(point, index) in card.points" :key="index" class="text-base leading-[1.95] text-brand-text">
                        {{ point }}
                    </li>
                </ul>
            </div>
        </div>

        <p class="mt-5 text-[15px] text-brand-light">{{ closingLine || t('trip_show.fit.closing_line_default') }}</p>
    </section>
</template>
