<script setup>
defineProps({
    // Shape: [{ label, value, icon }]; a fact without a label shows its value only. The icon is not shown here.
    facts: { type: Array, default: () => [] },
});
</script>

<template>
    <!-- At the top of the sidebar card: the heading, what the page puts below it (the default slot), then a row per
         fact, the label left and the value right, divided by a line. The heading is only shown from laptop up, where
         the sidebar is the right column; in the panel below laptop only screen readers get it, as the name of the
         section. -->
    <section v-if="facts?.length" aria-labelledby="trip-key-facts-heading" class="pb-3 laptop:pb-4">
        <h3 id="trip-key-facts-heading" class="sr-only laptop:not-sr-only text-lg font-semibold text-brand-primary laptop:mb-1">
            {{ $t('trip_show.key_facts_heading') }}
        </h3>
        <slot></slot>
        <ul class="text-[15px]">
            <li v-for="(fact, index) in facts" :key="index"
                class="flex items-baseline justify-between gap-4 py-2 border-b border-brand-secondary last:border-b-0">
                <span v-if="fact.label" class="min-w-0 text-brand-light">{{ fact.label }}</span>
                <span class="min-w-0 ml-auto font-medium text-right text-brand-text">{{ fact.value }}</span>
            </li>
        </ul>
    </section>
</template>
