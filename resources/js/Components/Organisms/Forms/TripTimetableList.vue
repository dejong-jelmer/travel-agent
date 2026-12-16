<script setup>
import { ref } from 'vue'
import { GripVertical, Plus } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { useRowKeys, useSortableList } from '@/Composables/useSortableList.js'

const { t } = useI18n()

// One direction of the timetable in the trip form: Dutch stations with one time each
const props = defineProps({
    // Shape: [{ station, time }], time as HH:MM, in display order. Edited in place; the server saves this order.
    rows: {
        type: Array,
        default: () => [],
    },
    // outbound or return: names the fields, so an error of the server lands on its row
    direction: {
        type: String,
        required: true,
    },
    heading: {
        type: String,
        required: true,
    },
    errors: {
        type: Object,
        default: null,
    },
})

// Keep in sync with TripTimetableRow::MAX_PER_DIRECTION and TripTimetableRow::MAX_STATION_LENGTH
const MAX_ROWS = 8
const STATION_MAX_LENGTH = 60

const keyOf = useRowKeys()
const fieldOf = (index, field) => `timetable.${props.direction}.${index}.${field}`

function addRow() {
    if (props.rows.length < MAX_ROWS) {
        props.rows.push({ station: '', time: '' })
    }
}

const list = ref(null)
useSortableList(list, `.timetable-${props.direction}-handle`, () => props.rows)
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-2 border-b border-gray-200 pb-2">
            <h4 class="font-semibold text-gray-800">{{ heading }}</h4>
            <span class="text-xs text-gray-700/50">
                {{ t('forms.trip.fields.timetable.count', { count: rows.length, max: MAX_ROWS }) }}
            </span>
        </div>

        <FormFeedback v-if="errors?.[`timetable.${direction}`]" :message="errors[`timetable.${direction}`]" />

        <ol v-if="rows.length" ref="list" class="space-y-2">
            <li v-for="(row, index) in rows" :key="keyOf(row)" class="group flex items-start gap-2">
                <span class="mt-2 p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                    :class="`timetable-${direction}-handle`" :title="t('forms.trip.fields.timetable.drag')">
                    <GripVertical class="w-4 h-4" aria-hidden="true" />
                </span>
                <div class="flex-1 min-w-0">
                    <label :for="fieldOf(index, 'station')" class="sr-only">
                        {{ t('forms.trip.fields.timetable.station', { heading, n: index + 1 }) }}
                    </label>
                    <input :id="fieldOf(index, 'station')" v-model="row.station" type="text" :maxlength="STATION_MAX_LENGTH"
                        :placeholder="t('forms.trip.fields.timetable.station_placeholder')" class="form-input w-full"
                        :class="errors?.[fieldOf(index, 'station')] ? 'ring-[2px] ring-status-error ring-offset-2 bg-status-error/20' : ''" />
                    <FormFeedback v-if="errors?.[fieldOf(index, 'station')]" :message="errors[fieldOf(index, 'station')]" />
                </div>
                <div class="w-28 shrink-0">
                    <label :for="fieldOf(index, 'time')" class="sr-only">
                        {{ t('forms.trip.fields.timetable.time', { heading, n: index + 1 }) }}
                    </label>
                    <input :id="fieldOf(index, 'time')" v-model="row.time" type="time" class="form-input w-full"
                        :class="errors?.[fieldOf(index, 'time')] ? 'ring-[2px] ring-status-error ring-offset-2 bg-status-error/20' : ''" />
                    <FormFeedback v-if="errors?.[fieldOf(index, 'time')]" :message="errors[fieldOf(index, 'time')]" />
                </div>
                <DeleteButton class="mt-1.5" @delete="rows.splice(index, 1)" />
            </li>
        </ol>

        <p v-else class="text-sm text-gray-700/40">{{ t('forms.trip.fields.timetable.empty') }}</p>

        <button type="button" :disabled="rows.length >= MAX_ROWS" @click="addRow"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-default bg-primary-default/5 rounded-md border border-primary-default/20 hover:bg-primary-default/10 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            <Plus class="w-4 h-4" aria-hidden="true" />
            {{ t('forms.trip.fields.timetable.add') }}
        </button>
    </div>
</template>
