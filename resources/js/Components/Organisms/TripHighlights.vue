<script setup>
import { computed, nextTick, ref, useId } from 'vue';
import { ChevronDown } from '@lucide/vue';

const props = defineProps({
    // Shape: [{ title, description, category, icon, label }], description null when the highlight only has a title;
    // category, icon and label null without a category. A trip without highlights passes an empty list and the
    // section is not shown.
    highlights: { type: Array, default: () => [] },
    // The trip's own heading or the default one, always filled by the server
    heading: { type: String, required: true },
    // How many highlights show before "Toon meer"; with no more than this, there is no button
    initialCount: { type: Number, default: 4 },
});

// The highlights past initialCount stay in the page, only hidden with v-show, so search engines still read them
const expanded = ref(false);
const gridId = useId();
const section = ref(null);

const hiddenCount = computed(() => Math.max(props.highlights.length - props.initialCount, 0));

const isVisible = (index) => expanded.value || index < props.initialCount;

// Collapsing pulls the button up by the height of the hidden cards. When that leaves the heading above the window
// (or under the sticky header, which the section's scroll margin keeps clear of), scroll back to the heading, so the
// visitor does not land somewhere further down the page.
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
    <!-- Kept clear of the sticky header (header-height in tailwind.config.js) when "Toon minder" scrolls back to it -->
    <section v-if="highlights?.length" ref="section" aria-labelledby="trip-highlights-heading"
        class="scroll-mt-[calc(theme(header-height.laptop)+16px)]">
        <h2 id="trip-highlights-heading" class="text-[26px] font-semibold text-brand-primary mb-4">
            {{ heading }}
        </h2>

        <!-- Two columns from tablet up, stacked on phones. The second tile of a row comes into view a little later. -->
        <div :id="gridId" class="grid grid-cols-1 tablet:grid-cols-2 gap-4">
            <BaseCard v-for="(highlight, index) in highlights" v-show="isVisible(index)" :key="highlight.title"
                v-reveal="{ delay: index % 2 ? 80 : 0 }" as="article" padding="compact">
                <!-- Category: brand-primary/85 instead of brand-light keeps the small label at 4.9:1 on white (WCAG AA) -->
                <div v-if="highlight.category" class="flex items-center gap-[10px] mb-3">
                    <HighlightIcon :icon="highlight.icon" :stroke-width="1.8"
                        class="w-[22px] h-[22px] flex-shrink-0 text-brand-primary" />
                    <span class="text-[12px] tablet:text-[12.5px] uppercase tracking-[0.14em] text-brand-primary/85">
                        {{ highlight.label }}
                    </span>
                </div>
                <h3 class="text-lg font-semibold text-brand-primary" :class="{ 'mb-2': highlight.description }">
                    {{ highlight.title }}
                </h3>
                <p v-if="highlight.description" class="text-[15.5px] leading-[1.65] text-brand-text">
                    {{ highlight.description }}
                </p>
            </BaseCard>
        </div>

        <!-- The outlined look of the secondary buttons ("Stel een vraag"), a size smaller as it only unfolds the list -->
        <div v-if="hiddenCount > 0" class="mt-6 flex justify-center">
            <button type="button" data-testid="highlights-toggle" :aria-expanded="expanded" :aria-controls="gridId"
                @click="toggle"
                class="inline-flex items-center justify-center gap-2 border-2 border-brand-primary hover:bg-brand-primary/10 text-brand-primary font-poppins font-bold text-base px-[26px] py-[10px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                {{ expanded ? $t('trip_highlights.show_less') : $t('trip_highlights.show_more', { count: hiddenCount }) }}
                <ChevronDown aria-hidden="true"
                    class="w-4 h-4 flex-shrink-0 transition-transform duration-[250ms] motion-reduce:transition-none"
                    :class="{ 'rotate-180': expanded }" />
            </button>
        </div>
    </section>
</template>
