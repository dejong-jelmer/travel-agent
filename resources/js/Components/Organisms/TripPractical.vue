<script setup>
import { useId } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

// The "praktisch in" block near the end of the trip page: a few short facts about a destination, as a quiet close
// rather than a feature. The page only renders it for a destination with facts (see TripController::practical()).
defineProps({
    // The name of the destination, in capitals in the eyebrow
    name: { type: String, required: true },
    // Shape: [{ label, value }], at most four, in their order
    facts: { type: Array, required: true },
    // The published page about the destination, null without one: the link is then left out
    pageUrl: { type: String, default: null },
});

const headingId = useId();
</script>

<template>
    <section :aria-labelledby="headingId">
        <p :id="headingId" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ t('trip_show.practical.eyebrow', { name }) }}
        </p>

        <!-- Side by side, wrapping: one per row on phones, two from 480px, and from laptop each grows from 200px, so
             three or four share a row in a wide column. Each fact comes into view on its own, a little after the one
             before it. -->
        <dl class="flex flex-wrap gap-x-6 gap-y-5">
            <div v-for="(fact, index) in facts" :key="index" v-reveal="{ delay: index * 80 }"
                class="flex-[1_1_100%] min-[480px]:flex-[0_1_calc(50%-12px)] laptop:flex-[1_1_200px]">
                <dt class="text-[15px] font-medium leading-[1.75] text-brand-text">{{ fact.label }}</dt>
                <dd class="text-[15px] leading-[1.75] text-brand-light">{{ fact.value }}</dd>
            </div>
        </dl>

        <a v-if="pageUrl" :href="pageUrl"
            class="mt-6 inline-block text-[15px] font-semibold text-brand-primary underline-offset-4 hover:underline">
            {{ t('trip_show.practical.more', { name }) }}
        </a>
    </section>
</template>
