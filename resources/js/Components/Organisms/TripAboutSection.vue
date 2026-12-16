<script setup>
import { useI18n } from 'vue-i18n'
import TripAboutPeriod from './TripAboutPeriod.vue'
import TripAboutText from './TripAboutText.vue'
import TripAboutTips from './TripAboutTips.vue'
import TripSleepingComparison from './TripSleepingComparison.vue'
import TripTimetable from './TripTimetable.vue'

const { t } = useI18n()

// "Over deze reis": the practical story of the journey, from the travel period down to the local transport. The server
// only sends the blocks that have content; the page leaves the section out when none has.
defineProps({
    // Shape: { title, period, outward, return, tips, sleeping, timetable, localTransport, accommodation, additional },
    // see TripAboutService::forDisplay(). title is the h2, null for none: the eyebrow then carries the section.
    about: {
        type: Object,
        required: true,
    },
})
</script>

<template>
    <section aria-labelledby="over-deze-reis-heading">
        <p id="over-deze-reis-heading" class="mb-3 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ t('trip_show.section_nav.about') }}
        </p>
        <h2 v-if="about.title" class="text-xl laptop:text-2xl desktop:text-3xl leading-tight font-semibold text-brand-primary">
            {{ about.title }}
        </h2>

        <div class="mt-6 space-y-10">
            <TripAboutPeriod v-if="about.period?.length" :items="about.period" />

            <div v-if="about.outward || about.return" class="space-y-8">
                <TripAboutText v-if="about.outward" :title="about.outward.title" :html="about.outward.html" />
                <TripAboutText v-if="about.return" :title="about.return.title" :html="about.return.html" />
            </div>

            <TripAboutTips v-if="about.tips?.length" :tips="about.tips" />

            <TripSleepingComparison v-if="about.sleeping" :options="about.sleeping.options" :notes="about.sleeping.notes" />

            <TripTimetable v-if="about.timetable" :outbound="about.timetable.outbound" :return="about.timetable.return"
                :disclaimer="about.timetable.disclaimer" />

            <TripAboutText v-if="about.localTransport" :title="about.localTransport.title" :html="about.localTransport.html" />
            <TripAboutText v-if="about.accommodation" :title="about.accommodation.title" :html="about.accommodation.html" />
            <TripAboutText v-if="about.additional" :title="about.additional.title" :html="about.additional.html" />
        </div>
    </section>
</template>
