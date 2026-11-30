<script setup>
import { useI18n } from 'vue-i18n';
import { Package, ShieldCheck, UserRound } from '@lucide/vue';
import vvkrLogo from '@/../images/vvkr.webp';

const { t } = useI18n();

const points = [
    {
        icon: Package,
        titleKey: 'about_trust.points.arranged.title',
        lineKey: 'about_trust.points.arranged.line',
    },
    {
        icon: ShieldCheck,
        titleKey: 'about_trust.points.protected.title',
        lineKey: 'about_trust.points.protected.line',
    },
    {
        icon: UserRound,
        titleKey: 'about_trust.points.contact.title',
        lineKey: 'about_trust.points.contact.line',
    },
];
</script>

<template>
    <div class="bg-brand-secondary rounded-2xl p-8 tablet:p-10">
        <h3 class="font-poppins text-base tablet:text-lg font-medium text-brand-primary mb-8">
            {{ t('about_trust.trust_heading') }}
        </h3>

        <div class="grid grid-cols-1 tablet:grid-cols-3 gap-6">
            <div v-for="(point, index) in points" :key="index"
                class="flex flex-col items-center text-center gap-3">
                <component :is="point.icon" class="w-7 h-7 text-brand-primary" :stroke-width="1.75" />
                <h4 class="font-poppins font-semibold text-brand-text">
                    {{ t(point.titleKey) }}
                </h4>
                <p class="font-poppins text-sm text-brand-text/80 leading-relaxed">
                    {{ t(point.lineKey) }}
                </p>
            </div>
        </div>

        <div
            class="mt-8 pt-6 border-t border-brand-primary/15 flex flex-col tablet:flex-row tablet:items-center tablet:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="https://www.vvkr.nl/" target="_blank" rel="noopener noreferrer"
                    aria-label="VvKR - Vereniging van Kleinschalige Reisorganisaties"
                    class="block transition hover:scale-110 ease-in-out duration-300">
                    <img :src="vvkrLogo" width="240" height="149" alt="Logo VvKR - Vereniging van Kleinschalige Reisorganisaties"
                        class="h-8 w-auto" aria-hidden="true">
                </a>
                <a href="https://www.sto-garant.nl/" target="_blank" rel="noopener noreferrer"
                    aria-label="STO Garant"
                    class="block transition hover:scale-110 ease-in-out duration-300">
                    <StoSmall class="h-8 w-8" aria-hidden="true" />
                </a>
            </div>
            <div class="inline text-sm">
                {{ t('about_trust.read_about') }}
                <DefaultLink :href="route('guarantee')" class="text-sm">
                    STO-Garant →
                </DefaultLink>
                {{ t('about_trust.and_about') }}
                <DefaultLink :href="route('vvkr')" class="text-sm">
                    de VvKR →
                </DefaultLink>
            </div>
        </div>
    </div>
</template>
