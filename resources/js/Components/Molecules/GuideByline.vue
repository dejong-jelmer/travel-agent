<script setup>
import { computed } from 'vue';
import { useMediaQuery } from '@vueuse/core';
import portrait from '@/../images/me_thumb.webp';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

// Who tells the story of the trip: my photo and name, signed like a letter, and a question by message
defineProps({
    // Filled in in the message, so the chat starts with the trip it is about
    questionMessage: { type: String, default: null },
});

// From 480px the question sits at the right edge of the column, so its menu lines up with that edge to stay inside it
const wide = useMediaQuery('(min-width: 480px)');
const menuAlign = computed(() => (wide.value ? 'right' : 'left'));
</script>

<template>
    <!-- One row: photo, name with a line below it, and the question at the right. Below 480px the question goes under
         the name, aligned left. The photo is decorative next to the name; the texts wrap rather than being cut off. -->
    <div data-testid="guide-byline"
        class="flex flex-col items-start gap-4 min-[480px]:flex-row min-[480px]:items-center min-[480px]:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            <img :src="portrait" alt="" width="44" height="44" loading="lazy"
                class="w-11 h-11 shrink-0 rounded-full object-cover" />
            <div class="min-w-0">
                <p class="text-[17px] font-semibold text-brand-text">{{ $t('about.founder.name') }}</p>
                <p class="mt-0.5 text-[15px] text-brand-light">{{ $t('socials.byline_prompt') }}</p>
            </div>
        </div>
        <MessageMenu class="shrink-0" :message="questionMessage" :align="menuAlign"
            button-class="inline-flex items-center min-h-[44px] rounded-full border border-brand-primary/25 bg-transparent px-5 py-[11px] text-[15px] font-semibold text-brand-primary transition-colors hover:border-brand-primary/50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
            {{ $t('socials.message_button') }}
        </MessageMenu>
    </div>
</template>
