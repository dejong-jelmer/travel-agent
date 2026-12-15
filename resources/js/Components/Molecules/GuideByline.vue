<script setup>
import { MessageCircle } from '@lucide/vue';
import portrait from '@/../images/me_thumb.webp';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

// Who tells the story of the trip: my photo and name, signed like a letter, and a question by message
defineProps({
    // Filled in in the message, so the chat starts with the trip it is about
    questionMessage: { type: String, default: null },
});
</script>

<template>
    <!-- The question sits next to the name, below it when there is no room; the photo is decorative next to the name.
         The button is the quiet round one of the introduction on the home page (Trust). -->
    <div data-testid="guide-byline" class="flex flex-wrap items-center gap-x-4 gap-y-3">
        <p class="flex items-center gap-3 text-base">
            <img :src="portrait" alt="" width="40" height="40" loading="lazy"
                class="w-10 h-10 shrink-0 rounded-full object-cover" />
            <span class="font-semibold text-brand-text">{{ $t('about.founder.name') }}</span>
        </p>
        <MessageMenu :message="questionMessage"
            button-class="inline-flex items-center gap-1.5 rounded-full border border-brand-primary/25 px-3 py-1 text-sm text-brand-light transition-colors hover:text-brand-primary hover:border-brand-primary/50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
            <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
            {{ $t('socials.message_button') }}
        </MessageMenu>
    </div>
</template>
