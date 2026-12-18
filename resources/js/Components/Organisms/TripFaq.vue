<script setup>
import { ChevronDown } from '@lucide/vue';

defineProps({
    // Shape: [{ id, question, answer }], the frequently asked questions of the trip in their order. A trip without
    // them passes an empty list and the section is not shown.
    faqs: { type: Array, default: () => [] },
});
</script>

<template>
    <!-- Native details: the answers are in the HTML the server renders, as in the FAQPage structured data, and open
         and close with the keyboard and without script. Each question comes into view on its own. -->
    <BaseCard v-if="faqs.length" aria-labelledby="trip-faq-heading">
        <SectionHeader id="trip-faq-heading">{{ $t('trip_show.faq_heading') }}</SectionHeader>

        <div class="divide-y divide-brand-accent/20 border-y border-brand-accent/20">
            <details v-for="faq in faqs" :key="faq.id" v-reveal class="group">
                <summary
                    class="flex items-start justify-between gap-4 py-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[17px] tablet:text-lg leading-snug font-semibold text-brand-primary hover:text-brand-text transition-colors rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                    <span>{{ faq.question }}</span>
                    <!-- Turned over while the answer is open -->
                    <ChevronDown aria-hidden="true"
                        class="w-5 h-5 mt-0.5 flex-shrink-0 transition-transform duration-[250ms] motion-reduce:transition-none group-open:rotate-180" />
                </summary>
                <!-- The answer is plain text from the admin: its line breaks are kept -->
                <p class="pb-5 pr-9 text-base leading-relaxed text-brand-text whitespace-pre-line">{{ faq.answer }}</p>
            </details>
        </div>
    </BaseCard>
</template>
