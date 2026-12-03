<script setup>
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import heroImage from '@/../images/about.webp'
import heroImage960 from '@/../images/about-960.webp'
import heroImage1440 from '@/../images/about-1440.webp'
import meImage from '@/../images/me.webp'
import { useSocials } from '@/Composables/useSocials.js'

const { t, tm } = useI18n()
const { instagram, linkedin } = useSocials()

// The hero in the shape of an uploaded image with its variants, so PageHero renders it with a srcset
const hero = {
    sources: [
        { url: heroImage960, width: 960 },
        { url: heroImage1440, width: 1440 },
        { url: heroImage, width: 1920 },
    ],
    fallback_source: { url: heroImage1440, width: 1440, height: 1440 },
}

// The square photo covers the hero, so it is as wide as the hero is wide or high, whichever is more: the hero is at
// most 65vh and at least 420px high (h-hero-page)
const HERO_SIZES = 'max(100vw, 65vh, 420px)'

const intro = tm('about.intro')
const myStory = tm('about.my_story')
const approach = tm('about.approach')
const conviction = tm('about.conviction')
const missionStatement = tm('about.promise_statement')

</script>

<template>
    <Layout>
        <!-- Hero -->
        <template v-slot:hero>
            <PageHero :responsive-image="hero" :sizes="HERO_SIZES" :title="t('about.hero.title')" :subtitle="t('about.hero.sub_title')"
                title-tag="p" />
        </template>
        <!-- Story -->
        <section class="bg-brand-secondary py-12 laptop:py-24">
                <div class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto px-6 laptop:px-8">

                    <div class="mt-8 flex flex-col laptop:flex-row gap-10 laptop:gap-16 items-start">

                        <!-- The photo only fades in, the story next to it also moves up -->
                        <div v-reveal="{ fade: true }" class="relative w-full laptop:w-2/5 flex-shrink-0">
                            <img :src="meImage" :alt="t('about.founder.name')"
                                class="w-full max-w-sm mx-auto laptop:max-w-none rounded-2xl shadow-lg object-right object-cover aspect-[3/4]"
                                loading="lazy" />
                            <div
                                class="absolute inset-0 rounded-2xl bg-gradient-to-t from-black/60 via-transparent to-transparent">
                            </div>
                            <div class="absolute bottom-0 left-0 right-0 z-10 px-6 pb-8">
                                <!-- The only h1 of the page, so the name is what search engines read as its subject -->
                                <h1 class="text-xl laptop:text-2xl font-poppins font-bold text-white leading-tight">
                                    {{ t('about.founder.name') }}
                                </h1>
                                <p class="mt-1 text-sm laptop:text-base text-white/80 font-poppins">
                                    {{ t('about.founder.role') }}
                                </p>
                            </div>
                        </div>
                        <div v-reveal class="w-full laptop:w-3/5 space-y-5">
                            <!-- The intro, a little larger. The line breaks in its first paragraph are deliberate -->
                            <div class="space-y-5 mb-12">
                                <h2 class="font-poppins font-normal text-3xl laptop:text-4xl text-brand-primary leading-tight">
                                    {{ t('about.intro_heading') }}
                                </h2>
                                <p v-for="(paragraph, i) in intro" :key="i"
                                    class="text-base laptop:text-lg text-brand-text leading-relaxed whitespace-pre-line">{{
                                        paragraph }}</p>
                            </div>
                            <div class="flex items-center gap-2 mb-6">
                                <div class="w-4 h-px bg-brand-accent"></div>
                                <span class="text-xs font-medium tracking-widest uppercase text-brand-primary">
                                    {{ t('about.story_label') }}
                                </span>
                            </div>
                            <p v-for="(paragraph, i) in myStory" :key="i"
                                class="text-sm laptop:text-base text-brand-text leading-relaxed">
                                {{ paragraph }}
                            </p>
                            <!-- Where to follow me -->
                            <p v-if="instagram || linkedin" class="flex flex-wrap items-center gap-x-6 text-sm laptop:text-base">
                                <a v-if="instagram" :href="instagram" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 min-h-[44px] font-semibold text-brand-primary underline-offset-4 hover:underline rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                                    <InstagramIcon class="w-5 h-5 shrink-0" />
                                    {{ t('about.follow_instagram') }}
                                </a>
                                <a v-if="linkedin" :href="linkedin" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 min-h-[44px] font-semibold text-brand-primary underline-offset-4 hover:underline rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                                    <LinkedInIcon class="w-5 h-5 shrink-0" />
                                    {{ t('about.linkedin') }}
                                </a>
                            </p>
                        </div>
                    </div>

                </div>
        </section>

        <section class="max-w-3xl mx-auto px-4 py-12 laptop:py-24 space-y-12 laptop:space-y-24">
            <!-- Approach -->
            <div v-reveal>
                <div class="flex items-center gap-2 mb-6">
                    <div class="w-4 h-px bg-brand-accent"></div>
                    <span class="text-xs font-medium tracking-widest uppercase text-brand-primary">
                        {{ t('about.approach_label') }}
                    </span>
                </div>
                <div class="mt-6 space-y-5">
                    <p v-for="(paragraph, i) in approach" :key="i"
                        class="text-sm laptop:text-base text-brand-text leading-relaxed">
                        {{ paragraph }}
                    </p>
                </div>
            </div>

            <!-- Conviction -->
            <div v-reveal>
                <div class="flex items-center gap-2 mb-6">
                    <div class="w-4 h-px bg-brand-accent"></div>
                    <span class="text-xs font-medium tracking-widest uppercase text-brand-primary">
                        {{ t('about.conviction_label') }}
                    </span>
                </div>
                <div class="mt-6 space-y-5">
                    <p v-for="(paragraph, i) in conviction" :key="i"
                        class="text-sm laptop:text-base text-brand-text leading-relaxed">
                        {{ paragraph }}
                    </p>
                </div>
            </div>

            <!-- Promise -->
            <div v-reveal>
                <div class="flex items-center gap-2 mb-6">
                    <div class="w-4 h-px bg-brand-accent"></div>
                    <span class="text-xs font-medium tracking-widest uppercase text-brand-primary">
                        {{ t('about.promise_label') }}
                    </span>
                </div>
                <div class="mt-6 space-y-5">
                    <p v-for="(paragraph, i) in missionStatement" :key="i"
                        :class="i === missionStatement.length - 1
                            ? 'text-base laptop:text-lg font-semibold text-brand-primary leading-relaxed mt-6'
                            : 'text-sm laptop:text-base text-brand-text leading-relaxed'">
                        {{ paragraph }}
                    </p>
                </div>
            </div>

            <TrustCard v-reveal />

            <!-- Call to action: the buttons of the hero, stacked and full width on phones. The secondary one in the brand
                 color, as on the light background of HowItWorks -->
            <div v-reveal>
                <div class="flex items-center gap-2 mb-6">
                    <div class="w-4 h-px bg-brand-accent"></div>
                    <span class="text-xs font-medium tracking-widest uppercase text-brand-primary">
                        {{ t('about.meet_label') }}
                    </span>
                </div>
                <p class="mt-6 text-sm laptop:text-base text-brand-text leading-relaxed">
                    {{ t('about.meet') }}
                </p>
                <div class="mt-8 flex flex-col tablet:flex-row gap-4">
                    <CalendlyLink
                        class="inline-flex items-center justify-center bg-brand-accent hover:bg-brand-accent/90 text-white font-poppins font-bold text-base laptop:text-xl px-7 py-3 rounded-full shadow-lg">
                        {{ t('about.meet_cta') }}
                    </CalendlyLink>
                    <Link :href="route('trips.index')"
                        class="inline-flex items-center justify-center border-2 border-brand-primary hover:bg-brand-primary/10 text-brand-primary font-poppins font-bold text-base laptop:text-xl px-[26px] py-[10px] rounded-full transition-colors">
                        {{ t('about.meet_cta_secondary') }}
                    </Link>
                </div>
            </div>

            <!-- Pullquote -->
            <div v-reveal class="w-full text-left">
                <p class="text-2xl laptop:text-4xl font-poppins text-brand-primary leading-tight">
                    {{ t('about.pullquote') }}
                </p>
            </div>
        </section>

        <!-- USP sectie -->
        <DecorativeLine />
        <section class="bg-white py-12 laptop:py-24">
            <USP />
        </section>

        <Newsletter />

    </Layout>
</template>
