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
    // Gallery image shown next to the card; without one the card takes the full width
    image: { type: Object, default: null },
    imageAlt: { type: String, default: '' },
    // Side of the photo from tablet on; on phones it always sits above the card
    imageSide: {
        type: String,
        default: 'left',
        validator: (value) => ['left', 'right'].includes(value),
    },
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

// Card and photo side by side from tablet on (text 8fr, photo 4fr), stacked with the photo on top on phones
const gridClass = computed(() => props.imageSide === 'left'
    ? 'grid gap-6 tablet:grid-cols-[minmax(0,4fr)_minmax(0,8fr)]'
    : 'grid gap-6 tablet:grid-cols-[minmax(0,8fr)_minmax(0,4fr)]');

// Rendered photo width per breakpoint (screens.js), following the layout around the story cards: the page padding
// (px-4, tablet:px-6), from laptop on the two-thirds column (grid-cols-3, gap-12, max-w-screen-desktop) and a third
// of that column minus the 24px gap from tablet on. Update this when that layout changes.
const imageSizes = '(min-width: 1350px) 276px, (min-width: 900px) calc(22.2vw - 24px), (min-width: 600px) calc(33.3vw - 24px), calc(100vw - 32px)';
</script>

<template>
    <div :class="image ? gridClass : undefined">
        <!-- The photo is positioned absolutely, so it follows the height of the card instead of adding its own.
             It fades in, while the card also moves up as it comes into view. -->
        <div v-if="image" v-reveal="{ fade: true }" class="relative aspect-[16/10] tablet:aspect-auto tablet:min-h-[280px]"
            :class="{ 'tablet:order-last': imageSide === 'right' }">
            <ResponsiveImage :image="image" :sizes="imageSizes" :alt="imageAlt" loading="lazy"
                class="absolute inset-0 w-full h-full object-cover rounded-xl" />
        </div>
        <BaseCard v-reveal :variant="variant" :aria-labelledby="section.title ? headingId : undefined">
            <h2 v-if="section.title" :id="headingId" class="text-[26px] font-semibold mb-4" :class="headingClass">
                {{ section.title }}
            </h2>
            <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
            <div class="prose prose-brand max-w-[68ch] text-[17px] leading-[1.75] prose-p:text-[17px] prose-p:leading-[1.75]"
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
        </BaseCard>
    </div>
</template>
