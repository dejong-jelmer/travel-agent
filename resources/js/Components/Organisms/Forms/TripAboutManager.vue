<script setup>
import { useI18n } from 'vue-i18n'
import TripTipsManager from './TripTipsManager.vue'
import TripTimetableList from './TripTimetableList.vue'
import TripSleepingOptionsPicker from './TripSleepingOptionsPicker.vue'

const { t } = useI18n()

// The "over deze reis" section in the trip form, in the order of the trip page. Saved with the rest of the trip.
defineProps({
    // The trip form, with about_title, practical_info, tips, timetable: { outbound, return }, timetable_disclaimer,
    // sleeping_options (ids) and route_exceptions
    form: {
        type: Object,
        required: true,
    },
    // The labels of the texts in practical_info, by key (PracticalInfo::labels())
    practicalSections: {
        type: Object,
        required: true,
    },
    // Shape: [{ id, name }], every sleeping option
    sleepingOptionOptions: {
        type: Array,
        default: () => [],
    },
    // Shape: { title, timetable_disclaimer }, the defaults of config/trip-about.php
    aboutDefaults: {
        type: Object,
        default: () => ({}),
    },
})

// Keep in sync with PracticalInfo::MAX_SHORT_TEXT_LENGTH
const SHORT_TEXT_MAX_LENGTH = 160
</script>

<template>
    <div class="space-y-8">
        <div>
            <h3 class="text-xl font-bold text-gray-800 border-b-2 border-primary-default pb-2">
                {{ t('forms.trip.fields.about.label') }}
            </h3>
            <p class="mt-2 text-xs text-gray-700/30">{{ t('forms.trip.fields.about.help') }}</p>
        </div>

        <div>
            <Input type="text" name="about_title" :label="t('forms.trip.fields.about_title.label')" maxlength="80"
                v-model="form.about_title" :feedback="form.errors.about_title" />
            <p class="mt-2 text-xs text-gray-700/30">
                {{ t('forms.trip.fields.about_title.help', { title: aboutDefaults.title }) }}
            </p>
        </div>

        <div class="grid gap-6 tablet:grid-cols-2">
            <Input v-for="key in ['travel_period', 'departure_dates']" :key="key" type="text" :name="`practical_info.${key}`"
                :label="practicalSections[key]" :maxlength="SHORT_TEXT_MAX_LENGTH" v-model="form.practical_info[key]"
                :feedback="form.errors[`practical_info.${key}`]" />
        </div>

        <template v-for="key in ['outward_journey', 'return_journey']" :key="key">
            <TipTap :name="`practical_info.${key}`" :label="practicalSections[key]" v-model="form.practical_info[key]"
                :feedback="form.errors[`practical_info.${key}`]" />
        </template>

        <TripTipsManager :tips="form.tips" :errors="form.errors" />

        <div class="space-y-4">
            <TripSleepingOptionsPicker :selected="form.sleeping_options" :options="sleepingOptionOptions"
                :errors="form.errors" />
            <div>
                <TextArea name="route_exceptions" :label="t('forms.trip.fields.route_exceptions.label')" :rows="2"
                    maxlength="500" v-model="form.route_exceptions" :feedback="form.errors.route_exceptions" />
                <p class="mt-2 text-xs text-gray-700/30">{{ t('forms.trip.fields.route_exceptions.help') }}</p>
            </div>
        </div>

        <div class="space-y-4">
            <div class="grid gap-6 laptop:grid-cols-2">
                <TripTimetableList direction="outbound" :heading="t('forms.trip.fields.timetable.outbound')"
                    :rows="form.timetable.outbound" :errors="form.errors" />
                <TripTimetableList direction="return" :heading="t('forms.trip.fields.timetable.return')"
                    :rows="form.timetable.return" :errors="form.errors" />
            </div>
            <div>
                <Input type="text" name="timetable_disclaimer" :label="t('forms.trip.fields.timetable_disclaimer.label')"
                    maxlength="255" :placeholder="aboutDefaults.timetable_disclaimer" v-model="form.timetable_disclaimer"
                    :feedback="form.errors.timetable_disclaimer" />
                <p class="mt-2 text-xs text-gray-700/30">{{ t('forms.trip.fields.timetable_disclaimer.help') }}</p>
            </div>
        </div>

        <template v-for="key in ['local_transport', 'accommodation', 'additional']" :key="key">
            <TipTap :name="`practical_info.${key}`" :label="practicalSections[key]" v-model="form.practical_info[key]"
                :feedback="form.errors[`practical_info.${key}`]" />
        </template>
    </div>
</template>
