<script setup>
import { ref, computed, useId } from 'vue'
import { ChevronDown } from '@lucide/vue'
import { useI18n } from 'vue-i18n'

const props = defineProps({
    // Shape: { id, quote, paragraphs, author_name, author_context, travelled_in, photo, link_url, link_label }, see
    // Testimonial::toDisplay()
    testimonial: {
        type: Object,
        required: true,
    },
})

const { t } = useI18n()

// Who the author is and when they travelled, on one line below the name
const details = computed(() => [props.testimonial.author_context, props.testimonial.travelled_in].filter(Boolean).join(' · '))
const paragraphs = computed(() => props.testimonial.paragraphs ?? [])
const linkText = computed(() => props.testimonial.link_label || t('quote_block.read_story'))

// The full report is always in the page, only visually collapsed. While collapsed it is inert, so the link at its end
// is out of the tab order and hidden from screen readers until the button opens it.
const open = ref(false)
const reportId = useId()

// Drawn outside the element, so the card padding leaves room for it
const actionClasses = 'inline-flex items-center gap-2 min-h-[44px] font-semibold text-brand-primary underline-offset-4 hover:underline rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-accent'
</script>

<template>
    <!-- The photo above the quote on phones, next to it from 640px on. Without a photo the text takes the full width. -->
    <article
        class="h-full flex flex-col min-[640px]:flex-row gap-5 min-[640px]:gap-7 px-6 py-6 min-[640px]:px-8 min-[640px]:py-7 bg-white rounded-[22px] shadow-[0_8px_26px_rgba(30,45,61,0.09)]">
        <!-- The caption names the author right next to it, so the photo needs no alt text of its own -->
        <ResponsiveImage v-if="testimonial.photo" :image="testimonial.photo" sizes="(min-width: 640px) 132px, 96px"
            alt="" loading="lazy"
            class="shrink-0 w-24 h-[120px] min-[640px]:w-[132px] min-[640px]:h-40 rounded-[14px] object-cover" />

        <div class="flex-1 min-w-0">
            <figure>
                <blockquote>
                    <p class="font-display text-[22px] font-semibold leading-[1.45] text-brand-primary">
                        {{ testimonial.quote }}
                    </p>
                </blockquote>
                <figcaption v-if="testimonial.author_name || details" class="mt-4">
                    <p v-if="testimonial.author_name" class="text-[15px] font-semibold text-brand-text">
                        {{ testimonial.author_name }}
                    </p>
                    <p v-if="details" class="mt-0.5 text-sm leading-[1.6] text-brand-light">{{ details }}</p>
                </figcaption>
            </figure>

            <template v-if="paragraphs.length">
                <button type="button" :aria-expanded="open" :aria-controls="reportId" @click="open = !open"
                    class="mt-3" :class="actionClasses">
                    {{ open ? t('quote_block.collapse') : t('quote_block.expand') }}
                    <ChevronDown aria-hidden="true"
                        class="w-5 h-5 shrink-0 transition-transform duration-[250ms] motion-reduce:transition-none"
                        :class="{ 'rotate-180': open }" />
                </button>

                <!-- Unfolds in place by animating the row height from 0fr to 1fr, so the height needs no measuring -->
                <div :id="reportId" :inert="!open"
                    class="grid transition-[grid-template-rows,opacity] duration-[250ms] ease-out motion-reduce:transition-none"
                    :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                    <!-- Room for the focus outline of the link, which the clipping would cut off; vertical padding goes
                         on the inner element, as padding here would stay visible when collapsed -->
                    <div class="overflow-hidden -mx-1 px-1">
                        <div class="pt-3 pb-1 max-w-[68ch] space-y-4 text-base leading-[1.8] text-brand-text">
                            <p v-for="(paragraph, index) in paragraphs" :key="index">{{ paragraph }}</p>
                            <p v-if="testimonial.link_url">
                                <a :href="testimonial.link_url" :class="actionClasses">{{ linkText }}&nbsp;→</a>
                            </p>
                        </div>
                    </div>
                </div>
            </template>

            <a v-else-if="testimonial.link_url" :href="testimonial.link_url" class="mt-3" :class="actionClasses">
                {{ linkText }}&nbsp;→
            </a>
        </div>
    </article>
</template>
