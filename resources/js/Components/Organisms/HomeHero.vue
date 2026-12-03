<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRevealEffect } from '@/Composables/useRevealEffect.js';
import heroVideo from '@/../videos/home-hero.mp4';
import heroImage from '@/../images/hero-poster.webp';
import heroImagePortrait from '@/../images/hero-poster-portrait.webp';
import screens from '@/screens.js';
import { ArrowDown } from '@lucide/vue';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

const { t } = useI18n();

const { rootRef, visible, reveal } = useRevealEffect();

const videoRef = ref(null)

// The video gets its source only once the page has loaded, so it does not compete with the poster, the fonts and the
// scripts for the connection. The server-rendered HTML therefore has no src or autoplay, which would start the
// download at once.
const startVideo = () => {
    const video = videoRef.value
    if (!video) return

    // Loading a source resets the playback rate to the default one
    video.defaultPlaybackRate = 0.8
    video.playbackRate = 0.8
    video.autoplay = true
    video.src = heroVideo
}

onMounted(() => {
    // Phones (below the tablet breakpoint), visitors who ask to save data and visitors who prefer reduced motion keep
    // the poster. Hiding the video with CSS would not stop the download.
    const keepPoster = window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || !window.matchMedia(`(min-width: ${screens.tablet})`).matches
        || navigator.connection?.saveData

    if (keepPoster) return

    // After an Inertia visit the page has loaded long before
    if (document.readyState === 'complete') {
        startVideo()
    } else {
        window.addEventListener('load', startVideo, { once: true })
    }
})

onBeforeUnmount(() => window.removeEventListener('load', startVideo))
</script>

<template>
    <div ref="rootRef" class="relative h-hero-home flex px-6 overflow-hidden">
        <!-- The poster, behind the video until it plays. A picture rather than the poster attribute, which cannot vary
             per screen: a portrait hero only shows the middle of the frame, at the same scale, so portrait screens get
             that center crop. The media query matches the preload in HomeController::home. -->
        <picture>
            <source media="(max-aspect-ratio: 3/5)" :srcset="heroImagePortrait">
            <img :src="heroImage" alt="" width="1280" height="720" fetchpriority="high"
                class="absolute inset-0 w-full h-full object-cover">
        </picture>
        <video ref="videoRef" class="absolute inset-0 w-full h-full object-cover" preload="none" muted loop playsinline />
        <!-- Darkens the left, behind the text, fading out at 60% of the width -->
        <div
            class="absolute inset-0 bg-gradient-to-r from-[rgba(20,30,40,0.55)] to-transparent to-60% pointer-events-none">
        </div>
        <!-- Darkens the top so the transparent nav stays readable on light footage -->
        <div
            class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-brand-text/50 to-transparent pointer-events-none">
        </div>

        <div class="relative w-full max-w-screen-desktop mx-auto">
            <div
                class="absolute inset-x-0 top-[57%] tablet:top-[60%] laptop:top-[50%] -translate-y-1/2 flex flex-col items-start gap-8 tablet:gap-12 laptop:gap-6">
                <!-- The longest title line is about 10.2em wide when stacked and 17.9em on one line (Poppins bold,
                     tracking-wider), so the vw sizes keep it inside the px-6 padding; the title only wraps as a fallback -->
                <h1
                    class="text-brand-secondary font-poppins font-bold text-[clamp(1.25rem,8vw,2.25rem)]/[1.1] tablet:text-5xl laptop:text-[clamp(2.5rem,5vw,3.75rem)]/none select-none text-left text-balance [text-shadow:_0_0_16px_rgb(0_0_0_/_0.55),_0_1px_3px_rgb(0_0_0_/_0.6)]">
                    <span v-bind="reveal(10)" :class="visible ? 'opacity-100' : 'opacity-0'"
                        class="block laptop:inline transition-opacity duration-[1200ms] ease-in-out tracking-wider">{{
                            t('hero.title') }}</span>
                    <span class="hidden laptop:inline">&nbsp;</span>
                    <span v-bind="reveal(100)" :class="visible ? 'opacity-100' : 'opacity-0'"
                        class="drop-shadow-2xl block laptop:inline transition-opacity duration-[1200ms] ease-in-out tracking-wider">{{
                            t('hero.sub_title') }}</span>
                </h1>
                <p v-bind="reveal(250)" :class="visible ? 'opacity-100' : 'opacity-0'"
                    class="text-brand-secondary font-poppins font-normal text-xl laptop:text-3xl max-w-xl laptop:max-w-4xl text-left text-balance tracking-wide transition-opacity duration-[1200ms] ease-in-out [text-shadow:_0_0_16px_rgb(0_0_0_/_0.55),_0_1px_3px_rgb(0_0_0_/_0.6)]">
                    {{ t('hero.tagline') }}
                </p>
                <!-- Stacked and full width on phones, side by side from tablet on -->
                <div v-bind="reveal(500)" :class="visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                    class="transition-all duration-[1200ms] ease-out w-full tablet:w-auto flex flex-col tablet:flex-row gap-4">
                    <a href="#reizen"
                        class="inline-flex items-center justify-center bg-brand-accent hover:bg-brand-accent/90 text-white font-poppins font-bold text-base laptop:text-xl px-7 py-3 rounded-full shadow-lg">
                        {{ t('hero.cta') }}
                        <ArrowDown class="h-4" />
                    </a>
                    <!-- A message or a call. The border takes the place of 2px of padding, so both buttons are the same
                         size. The menu opens upward: the hero clips what sticks out below it. -->
                    <MessageMenu placement="top"
                        button-class="w-full inline-flex items-center justify-center border-2 border-white hover:bg-white/10 text-white font-poppins font-bold text-base laptop:text-xl px-[26px] py-[10px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        {{ t('socials.message_button') }}
                    </MessageMenu>
                </div>
            </div>
        </div>

        <ScrollIndicator />
    </div>
</template>
