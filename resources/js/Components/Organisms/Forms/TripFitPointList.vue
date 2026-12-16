<script setup>
import { onBeforeUnmount, ref, toRaw, watch } from 'vue'
import { GripVertical, Plus } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import Sortable from 'sortablejs'

const { t } = useI18n()

// One column of the "past deze reis bij je" block in the trip form: the points of one kind
const props = defineProps({
    // Shape: [{ text }], in display order. Edited in place, as the form holds it; the server saves the order of this list.
    points: {
        type: Array,
        default: () => [],
    },
    // fits or does_not_fit: names the fields, so an error of the server lands on its row
    kind: {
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

// Keep in sync with TripFitPoint::MAX_TEXT_LENGTH and TripFitPoint::MAX_PER_KIND
const MAX_TEXT_LENGTH = 120
const MAX_POINTS = 8

// A point has no id to key its row on, so every row gets a key of its own for as long as the page is open
const rowKeys = new WeakMap()
let lastRowKey = 0
const keyOf = (point) => {
    const row = toRaw(point)
    if (!rowKeys.has(row)) {
        rowKeys.set(row, ++lastRowKey)
    }
    return rowKeys.get(row)
}

const fieldOf = (index) => `fit_points.${props.kind}.${index}.text`

function addRow() {
    if (props.points.length < MAX_POINTS) {
        props.points.push({ text: '' })
    }
}

function removeRow(index) {
    props.points.splice(index, 1)
}

// Dragging by the handle, as in TripFaqsManager: Sortable moves the dragged element itself; it is put back right away,
// so Vue stays the only one moving elements, and the point moves in the list. A point stays in its own column. The
// list element comes and goes with the empty state.
const list = ref(null)
let sortable = null

watch(list, (element) => {
    sortable?.destroy()
    sortable = element
        ? Sortable.create(element, {
              handle: '.fit-point-handle',
              animation: 150,
              onEnd: ({ item, from, oldIndex, newIndex }) => {
                  if (oldIndex === newIndex) {
                      return
                  }

                  // Put it back between its old siblings. Not with appendChild: Vue keeps an empty text node at the
                  // end of the list, and an element after it would be out of Vue's reach.
                  item.remove()
                  const siblings = [...from.children]
                  siblings[oldIndex] ? siblings[oldIndex].before(item) : siblings[siblings.length - 1].after(item)

                  props.points.splice(newIndex, 0, ...props.points.splice(oldIndex, 1))
              },
          })
        : null
}, { flush: 'post' })

onBeforeUnmount(() => sortable?.destroy())
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-2 border-b border-gray-200 pb-2">
            <h4 class="font-semibold text-gray-800">{{ heading }}</h4>
            <span class="text-xs text-gray-700/50">
                {{ t('forms.trip.fields.fit_points.count', { count: points.length, max: MAX_POINTS }) }}
            </span>
        </div>

        <FormFeedback v-if="errors?.[`fit_points.${kind}`]" :message="errors[`fit_points.${kind}`]" />

        <ol v-if="points.length" ref="list" class="space-y-2">
            <li v-for="(point, index) in points" :key="keyOf(point)" class="group flex items-start gap-2">
                <span class="fit-point-handle mt-2 p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                    :title="t('forms.trip.fields.fit_points.drag')">
                    <GripVertical class="w-4 h-4" aria-hidden="true" />
                </span>
                <div class="flex-1 min-w-0">
                    <label :for="fieldOf(index)" class="sr-only">
                        {{ t('forms.trip.fields.fit_points.item', { heading, n: index + 1 }) }}
                    </label>
                    <input :id="fieldOf(index)" v-model="point.text" type="text" :maxlength="MAX_TEXT_LENGTH"
                        class="form-input w-full"
                        :class="errors?.[fieldOf(index)] ? 'ring-[2px] ring-status-error ring-offset-2 bg-status-error/20' : ''" />
                    <div class="mt-1 flex items-start justify-between gap-2 text-xs">
                        <FormFeedback v-if="errors?.[fieldOf(index)]" :message="errors[fieldOf(index)]" />
                        <!-- The length, as these lines must stay short enough to scan -->
                        <span class="ml-auto shrink-0 text-gray-700/50 tabular-nums">{{ point.text.length }}/{{ MAX_TEXT_LENGTH }}</span>
                    </div>
                </div>
                <DeleteButton class="mt-1.5" @delete="removeRow(index)" />
            </li>
        </ol>

        <p v-else class="text-sm text-gray-700/40">
            {{ t('forms.trip.fields.fit_points.empty') }}
        </p>

        <button type="button" :disabled="points.length >= MAX_POINTS" @click="addRow"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-default bg-primary-default/5 rounded-md border border-primary-default/20 hover:bg-primary-default/10 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            <Plus class="w-4 h-4" aria-hidden="true" />
            {{ t('forms.trip.fields.fit_points.add') }}
        </button>
    </div>
</template>
