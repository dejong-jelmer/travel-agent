<script setup>
import { computed, ref, onBeforeUnmount } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, usePage } from '@inertiajs/vue3'
import { Popover, PopoverButton, PopoverPanel } from '@headlessui/vue'
import { AtSign, CalendarDays, Check, Copy, MessageSquareText, NotebookPen } from '@lucide/vue'
import { useSocials } from '@/Composables/useSocials.js'
import { decodeEmail } from '@/Composables/useAntiSpamLinks.js'
import WhatsAppIcon from '@/Icons/WhatsAppIcon.vue'
import SignalIcon from '@/Icons/SignalIcon.vue'
import CalendlyLink from '@/Components/Atoms/CalendlyLink.vue'

// A button that opens a small menu to reach me: a message by WhatsApp, Signal or SMS (config/socials.php), an e-mail,
// the contact form, or a call planned in Calendly. The default slot is the content of the button. WhatsApp, SMS and
// the e-mail start with the message filled in, and Calendly gets it as the answer to its first question; Signal takes
// no message in its links. SMS is hidden on devices with a mouse, where an sms link mostly does nothing; that is done
// in CSS rather than script, so the server-rendered HTML is the same on every device. A message app that is not set
// is left out; the e-mail, the contact form and planning a call are always there.
const props = defineProps({
    // The message filled in in the chat, or null for an empty chat
    message: { type: String, default: null },
    // What the question is about, such as 'departure-7', sent along to Calendly where the visitor does not see it.
    // The message apps only take text, so they get no reference.
    reference: { type: String, default: null },
    // Where the contact form option leads: the form in the footer, or a url that fills in the trip (see
    // useContactForm.js), which needs an Inertia visit to reach the form
    contactFormUrl: { type: String, default: '#contact' },
    // Where the menu opens: below the button, or above it where there is no room below (the bottom of the window,
    // a card that clips its content)
    placement: { type: String, default: 'bottom', validator: (value) => ['top', 'bottom'].includes(value) },
    // Which edge of the button the menu lines up with, or stretch: as wide as the space the button is in, for a narrow
    // column that clips its content
    align: { type: String, default: 'left', validator: (value) => ['left', 'right', 'stretch'].includes(value) },
    buttonClass: { type: [String, Array, Object], default: '' },
    // The accessible name of the button, for a button whose text is hidden on some screens
    buttonLabel: { type: String, default: null },
})

const { t } = useI18n()
const { signal, whatsAppUrl, smsUrl } = useSocials()
const contactMail = usePage()?.props?.contact?.mail ?? {}
const encodedEmail = contactMail.link ?? null
// The address for display, as HTML spans that keep it from harvesters (AntiSpamEmailService::forDisplay())
const emailDisplay = contactMail.display ?? null

const options = computed(() => [
    { key: 'whatsapp', label: t('socials.options.whatsapp'), href: whatsAppUrl(props.message), icon: WhatsAppIcon, newTab: true },
    { key: 'signal', label: t('socials.options.signal'), href: signal, icon: SignalIcon, newTab: true },
    { key: 'sms', label: t('socials.options.sms'), href: smsUrl(props.message), icon: MessageSquareText, newTab: false, touchOnly: true },
].filter(option => option.href))

// The address is in the page only in its anti-spam form, so it is decoded on the click, like the other e-mail links
function sendEmail(close) {
    const email = encodedEmail && decodeEmail(encodedEmail)
    close()
    if (!email) return

    window.location.href = props.message ? `mailto:${email}?body=${encodeURIComponent(props.message)}` : `mailto:${email}`
}

// Puts the decoded address on the clipboard, for a visitor whose mailto links do nothing. The Clipboard API only
// exists on https; elsewhere (the local http site) the copy command on a hidden field does the same.
const copied = ref(false)
let copiedTimer = null

async function copyEmail() {
    const email = encodedEmail && decodeEmail(encodedEmail)
    if (!email) return

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(email)
        } else {
            const field = Object.assign(document.createElement('textarea'), { value: email, readOnly: true })
            field.style.cssText = 'position:fixed;opacity:0'
            document.body.append(field)
            field.select()
            const done = document.execCommand('copy')
            field.remove()
            if (!done) return
        }
    } catch {
        return
    }

    copied.value = true
    clearTimeout(copiedTimer)
    copiedTimer = setTimeout(() => { copied.value = false }, 2000)
}

onBeforeUnmount(() => clearTimeout(copiedTimer))

const alignClass = { left: 'left-0 w-64', right: 'right-0 w-64', stretch: 'inset-x-0' }[props.align]

const optionClass = 'flex items-center gap-3 min-h-[44px] rounded-lg px-3 text-sm font-medium text-brand-text hover:bg-brand-secondary focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-primary'
const iconClass = 'w-5 h-5 shrink-0 text-brand-primary'
const groupClass = 'mt-1 pt-1 border-t border-brand-primary/10'
</script>

<template>
    <Popover class="relative">
        <PopoverButton :class="buttonClass" :aria-label="buttonLabel ?? undefined">
            <slot></slot>
        </PopoverButton>

        <transition enter-active-class="motion-safe:transition motion-safe:duration-150 motion-safe:ease-out"
            enter-from-class="opacity-0 motion-safe:translate-y-1"
            leave-active-class="motion-safe:transition motion-safe:duration-100 motion-safe:ease-in"
            leave-to-class="opacity-0">
            <PopoverPanel v-slot="{ close }" data-testid="message-menu"
                class="absolute z-50 rounded-xl bg-white p-1.5 text-left shadow-lg ring-1 ring-brand-primary/15"
                :class="[placement === 'top' ? 'bottom-full mb-2' : 'top-full mt-2', alignClass]">
                <p class="px-3 pt-1.5 pb-1 text-xs font-medium text-brand-light">{{ t('socials.options_heading') }}</p>
                <ul>
                    <!-- The message apps -->
                    <li v-for="option in options" :key="option.key"
                        :class="{ '[@media(hover:hover)_and_(pointer:fine)]:hidden': option.touchOnly }">
                        <!-- An sms link opens in the messages app; a new tab would stay behind empty -->
                        <a :href="option.href" :target="option.newTab ? '_blank' : undefined"
                            :rel="option.newTab ? 'noopener noreferrer' : undefined" :data-testid="`message-${option.key}`"
                            :class="optionClass" @click="close()">
                            <component :is="option.icon" :class="iconClass" aria-hidden="true" />
                            {{ option.label }}
                        </a>
                    </li>
                    <!-- In writing, set apart from the message apps by a line -->
                    <li :class="{ [groupClass]: options.length }">
                        <a href="#" data-testid="message-email" :class="optionClass"
                            @click.prevent="sendEmail(close)">
                            <AtSign :class="iconClass" aria-hidden="true" />
                            {{ t('socials.options.email') }}
                        </a>
                        <!-- The address for where a mailto link does nothing: a click copies it. Shown in its anti-spam
                             form, with the decoy fourth span hidden as in the other e-mail links (app.css). Laid out as an
                             option, so the address lines up with the text above it. -->
                        <button v-if="emailDisplay" type="button" data-testid="message-email-address"
                            :aria-label="t('socials.copy_email')"
                            class="-mt-2 mb-1 flex w-full items-center gap-3 rounded-lg px-3 py-1 text-left text-xs text-brand-light hover:text-brand-primary focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-primary"
                            @click="copyEmail">
                            <!-- The copy icon in the icon column, below the @, so the address has all the width beside it -->
                            <span class="flex w-5 shrink-0 justify-center" aria-hidden="true">
                                <Check v-if="copied" class="h-3.5 w-3.5 text-brand-primary" />
                                <Copy v-else class="h-3.5 w-3.5" />
                            </span>
                            <!-- While copied the confirmation takes the place of the address, so the line keeps its width -->
                            <span v-if="copied" class="font-medium text-brand-primary" aria-hidden="true">{{ t('socials.email_copied') }}</span>
                            <span v-else class="break-all [&>span:nth-child(4)]:hidden" v-html="emailDisplay"></span>
                        </button>
                        <!-- Read out once the address is copied -->
                        <span class="sr-only" aria-live="polite">{{ copied ? t('socials.email_copied') : '' }}</span>
                    </li>
                    <li>
                        <a v-if="contactFormUrl.startsWith('#')" :href="contactFormUrl" data-testid="message-contact-form"
                            :class="optionClass" @click="close()">
                            <NotebookPen :class="iconClass" aria-hidden="true" />
                            {{ t('socials.options.contact_form') }}
                        </a>
                        <Link v-else :href="contactFormUrl" data-testid="message-contact-form" :class="optionClass"
                            @click="close()">
                            <NotebookPen :class="iconClass" aria-hidden="true" />
                            {{ t('socials.options.contact_form') }}
                        </Link>
                    </li>
                    <!-- A call, set apart by a line -->
                    <li :class="groupClass">
                        <CalendlyLink :answer="message" :reference="reference" data-testid="message-meeting"
                            :class="optionClass" @click="close()">
                            <CalendarDays :class="iconClass" aria-hidden="true" />
                            {{ t('socials.options.meeting') }}
                        </CalendlyLink>
                    </li>
                </ul>
            </PopoverPanel>
        </transition>
    </Popover>
</template>
