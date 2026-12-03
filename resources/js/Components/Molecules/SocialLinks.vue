<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useSocials } from '@/Composables/useSocials.js'
import WhatsAppIcon from '@/Icons/WhatsAppIcon.vue'
import InstagramIcon from '@/Icons/InstagramIcon.vue'
import LinkedInIcon from '@/Icons/LinkedInIcon.vue'

// A row of icon links to WhatsApp, Instagram and LinkedIn (config/socials.php), in the text color of the parent. The
// focus outline takes that color too, so it shows on any background the icons show on. A profile that is not set is
// left out.
const { t } = useI18n()
const { instagram, linkedin, whatsAppUrl } = useSocials()

const links = computed(() => [
    { key: 'whatsapp', href: whatsAppUrl(), label: t('socials.whatsapp_label'), icon: WhatsAppIcon },
    { key: 'instagram', href: instagram, label: t('socials.instagram_label'), icon: InstagramIcon },
    { key: 'linkedin', href: linkedin, label: t('socials.linkedin_label'), icon: LinkedInIcon },
].filter(link => link.href))
</script>

<template>
    <ul v-if="links.length" class="flex items-center gap-2" :aria-label="t('socials.list_label')">
        <li v-for="link in links" :key="link.key">
            <!-- 44px, the minimum touch target -->
            <a :href="link.href" target="_blank" rel="noopener noreferrer" :aria-label="link.label"
                class="flex items-center justify-center w-11 h-11 rounded-full transition-opacity hover:opacity-75 focus-visible:outline focus-visible:outline-2 focus-visible:outline-current">
                <component :is="link.icon" class="w-6 h-6" />
            </a>
        </li>
    </ul>
</template>
