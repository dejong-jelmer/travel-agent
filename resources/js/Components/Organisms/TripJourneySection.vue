<script setup>
import { computed } from 'vue';

const props = defineProps({
    // Shape: { key, title, html }, the section of the trip description chosen as the journey section
    section: { type: Object, required: true },
    // The trip's travel mode, see Trip::travelMode(): a night train trip gets the dark surface, a day train trip the
    // sand one. Only the colors differ, so the dark surface means the same on every trip.
    variant: {
        type: String,
        required: true,
        validator: (value) => ['night_train', 'day_train'].includes(value),
    },
    // Gallery image shown on the right of the text, or above it when the block is narrow
    image: { type: Object, default: null },
    imageAlt: { type: String, default: '' },
});

// A click on the photo asks the page to open it in the lightbox, with the clicked element to zoom from
defineEmits(['open-image']);

const headingId = computed(() => `trip-journey-${props.section.key}-heading`);

// Contrast of body, bold and links: on brand-text, secondary 12.4:1 and link 6.1:1; on brand-sand, brand-text 12.6:1 and
// primary 6.3:1 (WCAG AA). Links keep the underline from prose, as their color differs too little from the body text
// to stand out by color alone.
const VARIANTS = {
    night_train: {
        surface: 'bg-brand-text',
        heading: 'text-white',
        body: 'text-brand-secondary prose-headings:text-white prose-p:text-brand-secondary prose-strong:text-brand-secondary prose-a:text-brand-link prose-blockquote:text-brand-secondary prose-blockquote:border-brand-secondary/30 prose-hr:border-brand-secondary/20 marker:text-brand-secondary/70',
    },
    day_train: {
        surface: 'bg-brand-sand',
        heading: 'text-brand-primary',
        body: 'text-brand-text prose-p:text-brand-text prose-strong:text-brand-text prose-a:text-brand-primary prose-blockquote:text-brand-text marker:text-brand-light',
    },
};
const colors = computed(() => VARIANTS[props.variant]);

// With a photo, the text and the photo sit side by side once the block is 44rem wide (the text then keeps at least
// 22rem plus its padding), whether or not the sidebar is beside the content column. Below that the photo is on top, as
// on the description cards.
const SIDE_BY_SIDE = 'flex flex-col [@container(min-width:44rem)]:grid [@container(min-width:44rem)]:grid-cols-[minmax(0,1fr)_18rem]';

// Rendered photo width per breakpoint (screens.js), following the layout around this block: the page padding (px-4,
// tablet:px-6) and from laptop on the content column next to the 340px sidebar (gap-12). Side by side (from 752px, and
// again from 1140px) the photo is 18rem wide, on top it is as wide as the block. Update this when that layout changes.
const imageSizes = '(min-width: 1140px) 288px, (min-width: 900px) calc(100vw - 436px), (min-width: 752px) 288px, (min-width: 600px) calc(100vw - 48px), calc(100vw - 32px)';
</script>

<template>
    <!-- Full width of the content column, below the description cards. It moves up as it comes into view. -->
    <section v-reveal :aria-labelledby="section.title ? headingId : undefined"
        class="overflow-hidden rounded-[22px] [container-type:inline-size]" :class="colors.surface">
        <div :class="{ [SIDE_BY_SIDE]: image }">
            <div class="p-6 tablet:p-8">
                <p class="text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent mb-3">
                    {{ $t('trip_show.journey_eyebrow') }}
                </p>
                <h2 v-if="section.title" :id="headingId" class="text-xl laptop:text-2xl leading-tight font-semibold mb-4"
                    :class="colors.heading">
                    {{ section.title }}
                </h2>
                <!-- prose-brand sets its own size, line height and spacing on paragraphs, the prose-p modifiers override
                     those. The last child keeps no margin, so the padding alone sets the space at the bottom. -->
                <div class="prose prose-brand max-w-[640px] text-base leading-[1.85] prose-p:text-base prose-p:leading-[1.85] prose-p:mb-3.5 [&>:last-child]:mb-0"
                    :class="colors.body" v-html="section.html"></div>
            </div>
            <!-- Edge to edge: on top while narrow, side by side the whole right column. There the photo is taken out of
                 the flow, so the text alone sets the height and the photo covers it from top to bottom. The block clips
                 its corners, so the focus outline is drawn inside, following the rounded corners of the photo. -->
            <button v-if="image" type="button" aria-haspopup="dialog"
                class="relative order-first [@container(min-width:44rem)]:order-none rounded-t-[22px] [@container(min-width:44rem)]:rounded-tl-none [@container(min-width:44rem)]:rounded-br-[22px] cursor-zoom-in focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-brand-accent"
                @click="$emit('open-image', $event.currentTarget)">
                <ResponsiveImage :image="image" :sizes="imageSizes" :alt="imageAlt" loading="lazy"
                    class="w-full aspect-[16/10] object-cover [@container(min-width:44rem)]:absolute [@container(min-width:44rem)]:inset-0 [@container(min-width:44rem)]:h-full [@container(min-width:44rem)]:aspect-auto" />
            </button>
        </div>
    </section>
</template>
