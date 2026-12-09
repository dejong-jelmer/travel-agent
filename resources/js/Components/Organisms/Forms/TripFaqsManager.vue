<script setup>
import { onBeforeUnmount, ref, toRaw, watch } from 'vue'
import { GripVertical, Plus } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import Sortable from 'sortablejs'

const { t } = useI18n()

const props = defineProps({
    // Shape: [{ id, question, answer }], in display order; a new question has no id yet. Edited in place, as the form
    // holds it; the server saves the order of this list.
    faqs: {
        type: Array,
        default: () => [],
    },
    errors: {
        type: Object,
        default: null,
    },
})

// Keep in sync with Faq::MAX_QUESTION_LENGTH and Faq::MAX_ANSWER_LENGTH
const QUESTION_MAX_LENGTH = 255
const ANSWER_MAX_LENGTH = 2000

// A new question has no id to key its row on, so every row gets a key of its own for as long as the page is open
const rowKeys = new WeakMap()
let lastRowKey = 0
const keyOf = (faq) => {
    const row = toRaw(faq)
    if (!rowKeys.has(row)) {
        rowKeys.set(row, ++lastRowKey)
    }
    return rowKeys.get(row)
}

function addRow() {
    props.faqs.push({ question: '', answer: '' })
}

function removeRow(index) {
    props.faqs.splice(index, 1)
}

// Dragging by the handle, the same way as the lists of the travel plan: Sortable moves the dragged element itself; it
// is put back right away, so Vue stays the only one moving elements, and the question moves in the list. The list
// element comes and goes with the empty state.
const list = ref(null)
let sortable = null

watch(list, (element) => {
    sortable?.destroy()
    sortable = element
        ? Sortable.create(element, {
              handle: '.faq-handle',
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

                  props.faqs.splice(newIndex, 0, ...props.faqs.splice(oldIndex, 1))
              },
          })
        : null
}, { flush: 'post' })

onBeforeUnmount(() => sortable?.destroy())
</script>

<template>
    <div class="space-y-4">
        <div>
            <h3 class="text-xl font-bold text-gray-800 border-b-2 border-primary-default pb-2">
                {{ t('forms.trip.fields.faqs.label') }}
            </h3>
            <p class="mt-2 text-xs text-gray-700/30">
                {{ t('forms.trip.fields.faqs.help', { question: QUESTION_MAX_LENGTH, answer: ANSWER_MAX_LENGTH }) }}
            </p>
        </div>

        <FormFeedback v-if="errors?.faqs" :message="errors.faqs" />

        <ol v-if="faqs.length" ref="list" class="space-y-3">
            <li v-for="(faq, index) in faqs" :key="keyOf(faq)"
                class="p-4 bg-gray-50 rounded-md border border-gray-200 space-y-4 group">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="faq-handle p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                            :title="t('forms.trip.fields.faqs.drag')">
                            <GripVertical class="w-4 h-4" aria-hidden="true" />
                        </span>
                        <span class="text-sm font-medium text-gray-700">
                            {{ t('forms.trip.fields.faqs.item', { n: index + 1 }) }}
                        </span>
                    </div>
                    <DeleteButton @delete="removeRow(index)" />
                </div>

                <Input
                    type="text"
                    :name="`faqs.${index}.question`"
                    :label="t('forms.trip.fields.faqs.question.label')"
                    :placeholder="t('forms.trip.fields.faqs.question.placeholder')"
                    :required="true"
                    :maxlength="QUESTION_MAX_LENGTH"
                    v-model="faq.question"
                    :feedback="errors?.[`faqs.${index}.question`]"
                />

                <TextArea
                    :name="`faqs.${index}.answer`"
                    :label="t('forms.trip.fields.faqs.answer.label')"
                    :placeholder="t('forms.trip.fields.faqs.answer.placeholder')"
                    :required="true"
                    :rows="4"
                    :maxlength="ANSWER_MAX_LENGTH"
                    v-model="faq.answer"
                    :feedback="errors?.[`faqs.${index}.answer`]"
                />
                <FormFeedback v-if="errors?.[`faqs.${index}.id`]" :message="errors[`faqs.${index}.id`]" />
            </li>
        </ol>

        <!-- Empty state -->
        <p v-else class="text-sm text-gray-700/40">
            {{ t('forms.trip.fields.faqs.empty') }}
        </p>

        <button type="button" @click="addRow"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-default bg-primary-default/5 rounded-md border border-primary-default/20 hover:bg-primary-default/10 transition-colors">
            <Plus class="w-4 h-4" />
            {{ t('forms.trip.fields.faqs.add') }}
        </button>
    </div>
</template>
