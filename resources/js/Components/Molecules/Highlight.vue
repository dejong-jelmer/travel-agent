<script setup>
// One highlight of a trip, as TripHighlights lists them: its icon in a tinted circle, the name and the line under it
defineProps({
    // Shape: { title, description, icon }, description null when the highlight only has a title, icon null without a
    // category (HighlightIcon then shows its neutral icon)
    highlight: { type: Object, required: true },
});
</script>

<template>
    <div class="flex gap-3.5">
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-brand-primary/10" aria-hidden="true">
            <HighlightIcon :icon="highlight.icon" :stroke-width="1.8" class="h-5 w-5 text-brand-primary" />
        </span>
        <!-- The padding centres the first line of the name (17px, leading-snug) on the 40px circle, also when it wraps -->
        <div class="min-w-0 pt-2">
            <h3 class="text-[17px] leading-snug text-brand-primary">{{ highlight.title }}</h3>
            <p v-if="highlight.description" class="mt-1 text-sm leading-[1.6] text-brand-text">{{ highlight.description }}</p>
        </div>
    </div>
</template>
