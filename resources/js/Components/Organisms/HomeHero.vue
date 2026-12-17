<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRevealEffect } from '@/Composables/useRevealEffect.js';
import heroVideo from '@/../videos/home-hero.mp4';
import heroImage from '@/../images/hero-poster.webp';
import heroImagePortrait from '@/../images/hero-poster-portrait.webp';
import screens from '@/screens.js';
import { ArrowDown, Check, MessageCircle } from '@lucide/vue';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

const { t } = useI18n();

const { rootRef, visible, reveal } = useRevealEffect();

const videoRef = ref(null)

// Keeps the white text readable on light footage, on top of the darkening overlays
const textShadow = '[text-shadow:_0_0_16px_rgb(0_0_0_/_0.55),_0_1px_3px_rgb(0_0_0_/_0.6)]'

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
        <video ref="videoRef" class="absolute inset-0 w-full h-full object-cover" preload="none" muted loop
            playsinline />
        <!-- Darkens the left, behind the text, fading out at 60% of the width -->
        <div
            class="absolute inset-0 bg-gradient-to-r from-[rgba(20,30,40,0.55)] to-transparent to-60% pointer-events-none">
        </div>
        <!-- Darkens the top so the transparent nav stays readable on light footage -->
        <div class="absolute inset-0 bg-gradient-to-tr from-brand-text/70 via-brand-text/30 to-transparent">
        </div>

        <!-- The text sits low on the left, where the eye lands after taking in the image, and clear of the scroll
             indicator. It follows one reading path: a small eyebrow with the slogan, the title as the one large
             element, a short supporting line, then one primary and one secondary action. The sizes grow with the
             window rather than jump at the breakpoints, and stay modest on a laptop beside the text-base nav. -->
        <div class="relative w-full max-w-screen-desktop mx-auto">
            <div class="absolute inset-x-0 bottom-[12%] tablet:bottom-[16%] flex flex-col items-start">
                <div v-bind="reveal(100)"
                    :class="[visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4', textShadow]"
                    class="flex flex-col items-start transition-all duration-[600ms] ease-out">
                    <p
                        class="flex items-center gap-3 text-xs tablet:text-sm font-semibold uppercase tracking-[0.2em] text-brand-secondary/90">
                        <span class="w-8 h-0.5 rounded-full bg-brand-accent" aria-hidden="true"></span>
                        {{ t('hero.sub_title') }}
                    </p>
                    <h1
                        class="mt-4 tablet:mt-5 text-brand-secondary/90 text-[clamp(2.125rem,1.25rem+3.5vw,3.5rem)] leading-[1.05] tracking-tight text-balance">
                        {{ t('hero.title') }}
                    </h1>
                    <p
                        class="mt-4 tablet:mt-5 max-w-[34ch] laptop:max-w-[46ch] text-brand-secondary/90 text-[clamp(1.0625rem,0.95rem+0.45vw,1.375rem)] leading-relaxed text-pretty">
                        {{ t('hero.tagline') }}
                    </p>
                </div>

                <!-- Stacked and full width on phones, side by side from tablet on, and from laptop as large as the
                     button in the nav. The amber button is the one main action; the question is the quieter way in. -->
                <div v-bind="reveal(200)" :class="visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                    class="mt-8 tablet:mt-10 w-full tablet:w-auto flex flex-col tablet:flex-row gap-3 transition-all duration-[600ms] ease-out">
                    <a href="#reizen"
                        class="group inline-flex items-center justify-center gap-2 bg-brand-accent hover:bg-brand-accent/90 text-white font-bold text-base px-7 py-3 laptop:px-5 laptop:py-2 rounded-full shadow-lg shadow-black/25 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        {{ t('hero.cta') }}
                        <ArrowDown
                            class="w-4 h-4 motion-safe:transition-transform motion-safe:group-hover:translate-y-0.5"
                            aria-hidden="true" />
                    </a>
                    <!-- A message or a call, on frosted glass so it reads on any footage. The border takes the place of
                         2px of padding, so both buttons are the same size. The menu opens upward: the hero clips what
                         sticks out below it. -->
                    <MessageMenu placement="top"
                        button-class="w-full inline-flex items-center justify-center gap-2 border-2 border-white/80 hover:border-white bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-bold text-base px-[26px] py-[10px] laptop:px-[18px] laptop:py-[6px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                        {{ t('socials.message_button') }}
                    </MessageMenu>
                </div>

                <!-- Quiet reassurance for a visitor who does not know the agency yet: words rather than logos, which
                     would not read on the footage, and small enough to leave the buttons the one thing to do. -->
                <p v-bind="reveal(300)"
                    :class="[visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4', textShadow]"
                    class="mt-5 flex items-center gap-2 text-xs tablet:text-sm text-brand-secondary/85 transition-all duration-[600ms] ease-out"
                    data-testid="affiliated">
                    <Check class="w-4 h-4 shrink-0 text-brand-accent" aria-hidden="true" />
                    {{ t('hero.affiliated') }}
                </p>
            </div>
        </div>

        <ScrollIndicator />
    </div>
</template>
