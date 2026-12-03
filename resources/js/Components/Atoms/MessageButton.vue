<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useI18n } from 'vue-i18n'
import { MessageCircle } from '@lucide/vue'
import MessageMenu from '@/Components/Molecules/MessageMenu.vue'

// A floating button at the bottom right that opens the menu to send me a message (MessageMenu). On phones and
// tablets only the icon, so it covers little of the page; from laptop up with its label. It sits below modals and the
// cookie notice (both z-50), so it never covers the request form or the notice. While the footer is in view it is
// hidden: the footer has the same links, and the button would cover its links and its contact form.
defineProps({
    // The message filled in in the chat, or null for an empty chat
    message: { type: String, default: null },
    // Lifts the button above a fixed bar at the bottom of phones and tablets, such as the request bar of the trip page
    raised: { type: Boolean, default: false },
})

const { t } = useI18n()

const footerInView = ref(false)
let footerObserver = null
onMounted(() => {
    const footer = document.querySelector('footer')
    if (!footer || !('IntersectionObserver' in window)) return

    footerObserver = new IntersectionObserver(([entry]) => {
        footerInView.value = entry.isIntersecting
    })
    footerObserver.observe(footer)
})
onBeforeUnmount(() => footerObserver?.disconnect())
</script>

<template>
    <div data-testid="message-button"
        class="fixed right-4 laptop:right-6 z-40 motion-safe:transition-[opacity,visibility] motion-safe:duration-200"
        :class="[raised ? 'bottom-[128px] laptop:bottom-6' : 'bottom-4 laptop:bottom-6', { 'invisible opacity-0': footerInView }]">
        <MessageMenu :message="message" placement="top" align="right" :button-label="t('socials.message_button')"
            button-class="flex items-center gap-2 p-3 laptop:px-5 rounded-full bg-brand-primary text-white font-semibold shadow-lg ring-2 ring-white hover:bg-brand-primary/90 motion-safe:transition-transform motion-safe:duration-200 motion-safe:hover:scale-105 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
            <MessageCircle class="w-6 h-6 shrink-0" aria-hidden="true" />
            <span class="hidden laptop:inline">{{ t('socials.message_button') }}</span>
        </MessageMenu>
    </div>
</template>
