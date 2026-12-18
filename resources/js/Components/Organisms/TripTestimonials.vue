<script setup>
import { useId } from 'vue'

defineProps({
    // Shape: [{ id, quote, paragraphs, author_name, author_context, travelled_in, photo, link_url, link_label }], the
    // published testimonials of the trip in their order, see Testimonial::toDisplay(). A trip without them passes an
    // empty list and nothing is shown, the eyebrow included.
    testimonials: { type: Array, default: () => [] },
});

const eyebrowId = useId()
</script>

<template>
    <section v-if="testimonials.length" :aria-labelledby="eyebrowId">
        <p :id="eyebrowId" class="mb-3 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ $t('trip_show.testimonials_eyebrow') }}
        </p>
        <TripTestimonialCard v-if="testimonials.length === 1" v-reveal :testimonial="testimonials[0]" />
        <!-- A card per slide; all take the height of the tallest, which grows when its report unfolds. The slider comes
             into view as a whole: cards outside the scroll area count as out of view, so revealing them one by one
             would only fade them in once slid into view. -->
        <HorizontalSlider v-else v-reveal :items="testimonials" :label="$t('trip_show.testimonials_label')" :visible="1"
            :gap="16">
            <template #default="{ item }">
                <TripTestimonialCard :testimonial="item" />
            </template>
        </HorizontalSlider>
    </section>
</template>
