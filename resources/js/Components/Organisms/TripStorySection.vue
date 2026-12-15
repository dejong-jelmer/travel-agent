<script setup>
import { computed } from 'vue';
import { MessageCircle } from '@lucide/vue';
import portrait from '@/../images/me_thumb.webp';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

const props = defineProps({
    // Shape: { key, title, html }, one section of the trip description as split on its H2 headings
    section: { type: Object, required: true },
    // Light: the regular white card, dark: a card in the brand text color that makes the section stand out
    variant: {
        type: String,
        default: 'light',
        validator: (value) => ['light', 'dark'].includes(value),
    },
    // The section is told in the first person: it ends with my photo and name, signed like a letter, and a question
    guide: { type: Boolean, default: false },
    // The message filled in in that question, so the chat starts with the trip it is about
    questionMessage: { type: String, default: null },
    // Gallery image shown on top of the card
    image: { type: Object, default: null },
    imageAlt: { type: String, default: '' },
});

const headingId = computed(() => `trip-story-${props.section.key}-heading`);

// Contrast on brand-text: accent 6.5:1, secondary 12.4:1, link 6.1:1 (WCAG AA). Links keep the underline from
// prose, as their color differs too little from the body text (2:1) to stand out by color alone.
const headingClass = computed(() => props.variant === 'dark' ? 'text-brand-accent' : 'text-brand-primary');
const bylineNameClass = computed(() => props.variant === 'dark' ? 'text-brand-secondary' : 'text-brand-text');
// The quiet round button of the introduction on the home page (Trust); on the dark card in the light body color, as
// the brand colors have too little contrast there
const questionButtonClass = computed(() => [
    'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
    props.variant === 'dark'
        ? 'border-brand-secondary/30 text-brand-secondary/80 hover:text-brand-secondary hover:border-brand-secondary/60 focus-visible:outline-brand-secondary'
        : 'border-brand-primary/25 text-brand-light hover:text-brand-primary hover:border-brand-primary/50 focus-visible:outline-brand-primary',
].join(' '));
const proseClass = computed(() => props.variant === 'dark'
    ? 'text-brand-secondary prose-headings:text-brand-accent prose-p:text-brand-secondary prose-strong:text-brand-secondary prose-code:text-brand-secondary prose-blockquote:text-brand-secondary prose-blockquote:border-brand-secondary/30 prose-a:text-brand-link prose-hr:border-brand-secondary/20 marker:text-brand-secondary/70'
    : 'text-brand-text');

// Rendered photo width per breakpoint (screens.js), following the layout around the story cards: the page padding
// (px-4, tablet:px-6), from laptop on the content column next to the 340px sidebar (gap-12, max-w-screen-desktop) and
// the card grid on the trip page (gap-5): three cards in a row from 1100px on, two from 640px on, one below. Update
// this when that layout changes.
const imageSizes = '(min-width: 1350px) 292px, (min-width: 1100px) calc(33.3vw - 159px), (min-width: 900px) calc(50vw - 228px), (min-width: 640px) calc(50vw - 34px), (min-width: 600px) calc(100vw - 48px), calc(100vw - 32px)';
</script>

<template>
    <!-- A card in a grid: the photo on top, edge to edge, then the text. It moves up as it comes into view. -->
    <BaseCard v-reveal :variant="variant" padding="none" :aria-labelledby="section.title ? headingId : undefined"
        class="overflow-hidden rounded-[20px] shadow-[0_6px_22px_rgba(30,45,61,0.07)]">
        <ResponsiveImage v-if="image" :image="image" :sizes="imageSizes" :alt="imageAlt" loading="lazy"
            class="w-full aspect-[16/10] object-cover" />
        <div class="p-6">
            <h2 v-if="section.title" :id="headingId" class="text-[19px] font-semibold mb-3" :class="headingClass">
                {{ section.title }}
            </h2>
            <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
            <div class="prose prose-brand max-w-none text-[15px] leading-[1.7] prose-p:text-[15px] prose-p:leading-[1.7]"
                :class="proseClass" v-html="section.html"></div>

            <!-- Signed below the text, with a question by message next to the name (below it when there is no room);
                 the photo is decorative next to the name -->
            <div v-if="guide" data-testid="story-byline" class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-3">
                <p class="flex items-center gap-3 text-base">
                    <img :src="portrait" alt="" width="40" height="40" loading="lazy"
                        class="w-10 h-10 shrink-0 rounded-full object-cover" />
                    <span class="font-semibold" :class="bylineNameClass">{{ $t('about.founder.name') }}</span>
                </p>
                <MessageMenu :message="questionMessage" :button-class="questionButtonClass">
                    <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                    {{ $t('socials.message_button') }}
                </MessageMenu>
            </div>
        </div>
    </BaseCard>
</template>
