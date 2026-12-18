<script setup>
import { computed } from 'vue';

const props = defineProps({
    // Shape: { key, title, html }, one section of the trip description as split on its H2 headings
    section: { type: Object, required: true },
    // Gallery image shown on top of the card
    image: { type: Object, default: null },
    imageAlt: { type: String, default: '' },
});

// A click on the photo asks the page to open it in the lightbox, with the clicked element to zoom from
defineEmits(['open-image']);

const headingId = computed(() => `trip-story-${props.section.key}-heading`);

// Rendered photo width per breakpoint (screens.js), following the layout around the story cards: the page padding
// (px-4, tablet:px-6), from laptop on the content column next to the 340px sidebar (gap-12, max-w-screen-desktop) and
// the card grid on the trip page (gap-5): three cards in a row from 1100px on, two from 640px on, one below. Update
// this when that layout changes.
const imageSizes = '(min-width: 1350px) 292px, (min-width: 1100px) calc(33.3vw - 159px), (min-width: 900px) calc(50vw - 228px), (min-width: 640px) calc(50vw - 34px), (min-width: 600px) calc(100vw - 48px), calc(100vw - 32px)';
</script>

<template>
    <!-- A card in a grid: the photo on top, edge to edge, then the text. It moves up as it comes into view. -->
    <BaseCard v-reveal padding="none" :aria-labelledby="section.title ? headingId : undefined"
        class="overflow-hidden rounded-[20px] shadow-[0_6px_22px_rgba(30,45,61,0.07)]">
        <!-- The card clips its corners, so the focus outline is drawn inside, following the rounded top -->
        <button v-if="image" type="button" aria-haspopup="dialog"
            class="block w-full rounded-t-[20px] cursor-zoom-in focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-brand-accent"
            @click="$emit('open-image', $event.currentTarget)">
            <ResponsiveImage :image="image" :sizes="imageSizes" :alt="imageAlt" loading="lazy"
                class="w-full aspect-[16/10] object-cover" />
        </button>
        <div class="p-6">
            <h2 v-if="section.title" :id="headingId" class="text-base font-semibold mb-3 text-brand-primary">
                {{ section.title }}
            </h2>
            <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
            <div class="prose prose-brand max-w-none text-sm leading-[1.7] prose-p:text-sm prose-p:leading-[1.7] text-brand-text"
                v-html="section.html"></div>
        </div>
    </BaseCard>
</template>
