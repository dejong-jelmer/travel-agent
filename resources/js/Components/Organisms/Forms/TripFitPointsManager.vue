<script setup>
import { useI18n } from 'vue-i18n'
import TripFitPointList from './TripFitPointList.vue'

const { t } = useI18n()

// The "past deze reis bij je" block in the trip form: whether it shows, its closing line, and the points that fit the
// traveller next to those that fit less well. Saved with the rest of the trip.
defineProps({
    // The trip form, with show_fit_points, fit_closing_line and fit_points: { fits: [{ text }], does_not_fit: [{ text }] }
    form: {
        type: Object,
        required: true,
    },
    // The closing line of a trip without its own, named in the help text of fit_closing_line
    closingLineDefault: {
        type: String,
        default: '',
    },
})

// Keep in sync with Trip::MAX_FIT_CLOSING_LINE_LENGTH, TripFitPoint::MAX_TEXT_LENGTH and TripFitPoint::MAX_PER_KIND
const CLOSING_LINE_MAX_LENGTH = 160
const TEXT_MAX_LENGTH = 120
const MAX_POINTS = 8
</script>

<template>
    <div class="space-y-6">
        <div>
            <h3 class="text-xl font-bold text-gray-800 border-b-2 border-primary-default pb-2">
                {{ t('forms.trip.fields.fit_points.label') }}
            </h3>
            <p class="mt-2 text-xs text-gray-700/30">
                {{ t('forms.trip.fields.fit_points.help', { length: TEXT_MAX_LENGTH, max: MAX_POINTS }) }}
            </p>
        </div>

        <div class="flex items-center p-4 bg-white rounded-lg border border-gray-200">
            <Checkbox v-model="form.show_fit_points" name="show_fit_points" class="flex-1">
                <span class="font-medium text-gray-700">{{ t('forms.trip.fields.show_fit_points.label') }}</span>
                <span class="block text-xs text-gray-700/30 mt-1">{{ t('forms.trip.fields.show_fit_points.help') }}</span>
            </Checkbox>
        </div>
        <FormFeedback v-if="form.errors.show_fit_points" :message="form.errors.show_fit_points" />

        <div class="grid gap-6 laptop:grid-cols-2">
            <TripFitPointList kind="fits" :heading="t('forms.trip.fields.fit_points.fits')"
                :points="form.fit_points.fits" :errors="form.errors" />
            <TripFitPointList kind="does_not_fit" :heading="t('forms.trip.fields.fit_points.does_not_fit')"
                :points="form.fit_points.does_not_fit" :errors="form.errors" />
        </div>

        <div>
            <Input type="text" name="fit_closing_line" :label="t('forms.trip.fields.fit_closing_line.label')"
                :maxlength="CLOSING_LINE_MAX_LENGTH" v-model="form.fit_closing_line"
                :feedback="form.errors.fit_closing_line" />
            <p class="mt-2 text-xs text-gray-700/30">
                {{ t('forms.trip.fields.fit_closing_line.help', { line: closingLineDefault }) }}
            </p>
        </div>
    </div>
</template>
