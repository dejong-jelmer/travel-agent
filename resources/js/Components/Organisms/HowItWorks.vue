<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const steps = ['choose', 'request', 'travel'];
</script>

<template>
    <section class="bg-brand-background py-16 tablet:py-24 px-6 laptop:px-8">
        <div class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto">

            <div v-reveal>
                <div class="flex items-center gap-3 mb-5">
                    <span class="block w-10 h-0.5 bg-brand-accent"></span>
                    <p class="text-xs font-semibold tracking-[0.22em] uppercase text-brand-accent">
                        {{ t('how_it_works.eyebrow') }}
                    </p>
                </div>
                <h2 class="font-poppins text-3xl laptop:text-4xl text-brand-primary leading-tight mb-10">
                    {{ t('how_it_works.heading') }}
                </h2>
            </div>

            <!-- One column on phones and tablets, three from laptop on -->
            <ol class="grid grid-cols-1 laptop:grid-cols-3 gap-6 laptop:gap-8">
                <li v-for="(step, index) in steps" :key="step" v-reveal="{ delay: index * 80 }"
                    class="bg-white rounded-2xl p-8 tablet:p-10">
                    <span
                        class="flex items-center justify-center w-11 h-11 mb-6 rounded-full bg-brand-primary text-white font-poppins font-semibold"
                        aria-hidden="true">
                        {{ index + 1 }}
                    </span>
                    <h3 class="font-poppins font-semibold text-lg text-brand-text mb-3">
                        {{ t(`how_it_works.steps.${step}.title`) }}
                    </h3>
                    <!-- The line breaks in the text are deliberate -->
                    <p class="font-poppins text-base leading-relaxed text-brand-text whitespace-pre-line">{{
                        t(`how_it_works.steps.${step}.text`) }}</p>
                </li>
            </ol>

            <!-- The buttons of the hero, stacked and full width on phones. The primary one without its arrow down, as the
                 trips are above this section; the secondary one in the brand color, as white would not show here -->
            <div class="mt-10 flex flex-col tablet:flex-row gap-4">
                <a href="#reizen"
                    class="inline-flex items-center justify-center bg-brand-accent hover:bg-brand-accent/90 text-white font-poppins font-bold text-base laptop:text-xl px-7 py-3 rounded-full shadow-lg">
                    {{ t('how_it_works.cta') }}
                </a>
                <!-- A message or a call. The border takes the place of 2px of padding, so both buttons are the same
                size. The menu opens upward, as the button sits at the end of the section, low in the window. -->
                <MessageMenu
                    placement="top"
                    button-class="w-full inline-flex items-center justify-center border-2 border-brand-primary hover:bg-brand-primary/10 text-brand-primary font-poppins font-bold text-base laptop:text-xl px-[26px] py-[10px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary"
                >
                    {{ t("socials.message_button") }}
                </MessageMenu>
            </div>

        </div>
    </section>
</template>
