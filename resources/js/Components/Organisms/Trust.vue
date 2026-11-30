<script setup>
// import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import portrait480 from '@/../images/me-480.webp';
import portrait960 from '@/../images/me-960.webp';

const { t } = useI18n();

// The portrait in the shape of an uploaded image with its variants, for ResponsiveImage. The 4:3 photo is cropped to
// a square of 144px (176px from laptop on), so it is rendered 4/3 as wide as that.
const portrait = {
    sources: [
        { url: portrait480, width: 480 },
        { url: portrait960, width: 960 },
    ],
    fallback_source: { url: portrait960, width: 960, height: 720 },
};
</script>

<template>
    <section class="bg-white py-16 tablet:py-24 px-6 laptop:px-8">
        <div class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto">

            <div class="grid grid-cols-1 laptop:grid-cols-2 gap-10 laptop:gap-16 items-center">
                <div v-reveal class="flex flex-col tablet:flex-row items-start gap-6 laptop:gap-8 text-center tablet:text-left">
                    <figure class="shrink-0 -rotate-3 bg-white p-2 pb-6 rounded-sm self-center laptop:self-start
                        shadow-[0_14px_30px_-10px_rgba(30,45,61,0.4)]
                        motion-safe:transition-transform motion-safe:duration-300
                        motion-safe:hover:rotate-0 motion-safe:hover:scale-[1.02]">
                        <ResponsiveImage :image="portrait" sizes="(min-width: 900px) 235px, 192px"
                            :alt="t('about_trust.portrait_alt')"
                            class="w-36 h-36 laptop:w-44 laptop:h-44 object-cover object-[65%_center] rounded-[2px]"
                            loading="lazy" />
                    </figure>

                    <div>
                        <div class="flex items-center gap-3 mb-5">
                            <span class="block w-10 h-0.5 bg-brand-accent"></span>

                            <p
                                class="text-xs font-semibold tracking-[0.22em] uppercase text-brand-accent">
                                {{ t('about_trust.eyebrow') }}
                            </p>
                        </div>
                        <!-- Stays text-3xl on laptops: the column next to the photo is only about 220px wide there -->
                        <h2 class="font-poppins text-3xl desktop:text-4xl text-brand-primary leading-tight mb-6">
                            <span class="block">{{ t('about_trust.heading_first') }}</span>
                            <span class="block">{{ t('about_trust.heading_second') }}</span>
                        </h2>
                        <p class="font-poppins text-brand-text text-base laptop:text-lg leading-relaxed mb-4">
                            {{ t('about_trust.body_first') }}
                        </p>
                        <p class="font-poppins text-brand-text text-base laptop:text-lg leading-relaxed mb-4">
                            {{ t('about_trust.body_second') }}
                        </p>
                        <p class="font-poppins text-base">
                            <span class="font-semibold text-brand-text">{{ t('about.founder.name') }}</span>
                            <span class="text-brand-light"> · {{ t('about_trust.founder_role') }}</span>
                        </p>
                        <DefaultLink :href="route('about')" class="inline-block mt-6">
                            {{ t('about_trust.about_link') }} →
                        </DefaultLink>
                    </div>
                </div>
                <!-- Next to the introduction from laptop on, so it comes into view a little later -->
                <div v-reveal="{ delay: 80 }">
                    <TrustCard />
                </div>



            </div>

        </div>
    </section>
</template>
