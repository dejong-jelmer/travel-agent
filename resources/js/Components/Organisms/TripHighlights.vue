<script setup>
import { computed, nextTick, ref, useId } from 'vue';

const props = defineProps({
    // Shape: [{ title, description, category, icon }], description null when the highlight only has a title; category
    // and icon null without a category. A trip without highlights passes an empty list and the section is not shown.
    highlights: { type: Array, default: () => [] },
    // The trip's own heading, shown as the eyebrow of the section; without it the default heading
    heading: { type: String, default: null },
    // How many highlights show before "Toon nog"; with no more than this, there is no button
    initialCount: { type: Number, default: 6 },
});

// The highlights past initialCount stay in the page, only hidden with v-show, so search engines still read them
const expanded = ref(false);
const gridId = useId();
const section = ref(null);

const hiddenCount = computed(() => Math.max(props.highlights.length - props.initialCount, 0));

const isVisible = (index) => expanded.value || index < props.initialCount;

// Collapsing pulls the button up by the height of the hidden items. When that leaves the heading above the window
// (or under the sticky header and section menu, which the scroll margin the page gives the section keeps clear of),
// scroll back to the heading, so the visitor does not land somewhere further down the page.
const toggle = async () => {
    expanded.value = !expanded.value;
    if (expanded.value || !section.value) return;

    await nextTick();
    const scrollMargin = parseFloat(getComputedStyle(section.value).scrollMarginTop) || 0;
    if (section.value.getBoundingClientRect().top >= scrollMargin) return;

    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    section.value.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
};
</script>

<template>
    <section v-if="highlights?.length" ref="section" aria-labelledby="trip-highlights-heading">
        <p id="trip-highlights-heading" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ heading || $t('trip_highlights.heading_default') }}
        </p>

        <!-- Two columns from 640px on, in reading order across the row; one below. A hidden item takes no grid cell.
             The second item of a row comes into view a little later. role="list" keeps it a list for VoiceOver. -->
        <ul :id="gridId" role="list" class="grid list-none grid-cols-1 min-[640px]:grid-cols-2 gap-x-8 gap-y-5">
            <li v-for="(highlight, index) in highlights" v-show="isVisible(index)" :key="highlight.title"
                v-reveal="{ delay: index % 2 ? 80 : 0 }">
                <Highlight :highlight="highlight" />
            </li>
        </ul>

        <button v-if="hiddenCount > 0" type="button" data-testid="highlights-toggle" :aria-expanded="expanded"
            :aria-controls="gridId" @click="toggle"
            class="mt-5 text-[15px] font-semibold text-brand-primary underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
            {{ expanded ? $t('trip_highlights.show_less') : $t('trip_highlights.show_more', { count: hiddenCount }) }}
        </button>
    </section>
</template>
