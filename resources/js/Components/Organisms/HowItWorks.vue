<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const steps = ['choose', 'request', 'travel'];
</script>

<template>
    <section class="bg-brand-background py-16 tablet:py-24 px-6 laptop:px-8">
        <div class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto">

            <div v-reveal>
                <Eyebrow class="mb-5">{{ t('how_it_works.eyebrow') }}</Eyebrow>
                <h2 class="text-3xl laptop:text-4xl text-brand-primary leading-tight mb-10">
                    {{ t('how_it_works.heading') }}
                </h2>
            </div>

            <!-- A numbered dot per step, joined by a dashed line: down the left on phones and tablets, across from
                 laptop on, with three columns. The last dot is in the accent color, as the arrival. -->
            <ol class="grid grid-cols-1 laptop:grid-cols-3 gap-8">
                <li v-for="(step, index) in steps" :key="step" v-reveal="{ delay: index * 80 }"
                    class="relative pl-14 pt-1 laptop:p-0">
                    <span
                        class="absolute left-0 top-0 laptop:static flex items-center justify-center w-9 h-9 laptop:mb-5 rounded-full text-white font-semibold"
                        :class="index === steps.length - 1 ? 'bg-brand-accent' : 'bg-brand-primary'"
                        aria-hidden="true">
                        {{ index + 1 }}
                    </span>
                    <!-- The line to the next dot: from 12px after this dot into the gap below or beside the step -->
                    <span v-if="index < steps.length - 1"
                        class="absolute left-[17px] top-12 -bottom-6 border-l-2 border-dashed border-brand-earth laptop:left-12 laptop:right-0 laptop:top-[17px] laptop:bottom-auto laptop:border-l-0 laptop:border-t-2"
                        aria-hidden="true"></span>
                    <h3 class="font-semibold text-lg text-brand-primary mb-3">
                        {{ t(`how_it_works.steps.${step}.title`) }}
                    </h3>
                    <!-- The line breaks in the text are deliberate -->
                    <p class="text-base leading-relaxed text-brand-text whitespace-pre-line">{{
                        t(`how_it_works.steps.${step}.text`) }}</p>
                </li>
            </ol>

            <!-- The buttons of the hero, stacked and full width on phones. The primary one without its arrow down, as the
                 trips are above this section; the secondary one in the brand color, as white would not show here -->
            <div class="mt-10 flex flex-col tablet:flex-row gap-4">
                <a href="#reizen"
                    class="inline-flex items-center justify-center bg-brand-accent hover:bg-brand-accent/90 text-white font-bold text-base px-7 py-3 laptop:px-5 laptop:py-2 rounded-full shadow-lg">
                    {{ t('how_it_works.cta') }}
                </a>
                <!-- A message or a call. The border takes the place of 2px of padding, so both buttons are the same
                size. The menu opens upward, as the button sits at the end of the section, low in the window. -->
                <MessageMenu
                    placement="top"
                    button-class="w-full inline-flex items-center justify-center border-2 border-brand-primary hover:bg-brand-primary/10 text-brand-primary font-bold text-base px-[26px] py-[10px] laptop:px-[18px] laptop:py-[6px] rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary"
                >
                    {{ t("socials.message_button") }}
                </MessageMenu>
            </div>

        </div>
    </section>
</template>
