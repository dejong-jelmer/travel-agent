<script setup>
import { ref } from 'vue'
import { GripVertical, Plus } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { useRowKeys, useSortableList } from '@/Composables/useSortableList.js'

const { t } = useI18n()

// The tips of the "over deze reis" section in the trip form, as cards on the trip page
const props = defineProps({
    // Shape: [{ title, text }], text rich text from the editor, in display order. Edited in place, as the form holds it; the server saves this order.
    tips: {
        type: Array,
        default: () => [],
    },
    errors: {
        type: Object,
        default: null,
    },
})

// Keep in sync with TripTip::MAX_PER_TRIP and TripTip::MAX_TITLE_LENGTH
const MAX_TIPS = 4
const TITLE_MAX_LENGTH = 80

const keyOf = useRowKeys()

function addRow() {
    if (props.tips.length < MAX_TIPS) {
        props.tips.push({ title: '', text: '' })
    }
}

const list = ref(null)
useSortableList(list, '.tip-handle', () => props.tips)
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-2 border-b border-gray-200 pb-2">
            <h4 class="font-semibold text-gray-800">{{ t('forms.trip.fields.tips.label') }}</h4>
            <span class="text-xs text-gray-700/50">
                {{ t('forms.trip.fields.tips.count', { count: tips.length, max: MAX_TIPS }) }}
            </span>
        </div>

        <FormFeedback v-if="errors?.tips" :message="errors.tips" />

        <ol v-if="tips.length" ref="list" class="space-y-3">
            <li v-for="(tip, index) in tips" :key="keyOf(tip)" class="group p-4 bg-gray-50 rounded-md border border-gray-200 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="tip-handle p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                            :title="t('forms.trip.fields.tips.drag')">
                            <GripVertical class="w-4 h-4" aria-hidden="true" />
                        </span>
                        <span class="text-sm font-medium text-gray-700">
                            {{ t('forms.trip.fields.tips.item', { n: index + 1 }) }}
                        </span>
                    </div>
                    <DeleteButton @delete="tips.splice(index, 1)" />
                </div>
                <Input type="text" :name="`tips.${index}.title`" :label="t('forms.trip.fields.tips.title')"
                    :required="true" :maxlength="TITLE_MAX_LENGTH" v-model="tip.title"
                    :feedback="errors?.[`tips.${index}.title`]" />
                <TipTap :name="`tips.${index}.text`" :label="t('forms.trip.fields.tips.text')" :required="true"
                    v-model="tip.text" :feedback="errors?.[`tips.${index}.text`]" />
            </li>
        </ol>

        <p v-else class="text-sm text-gray-700/40">{{ t('forms.trip.fields.tips.empty') }}</p>

        <button type="button" :disabled="tips.length >= MAX_TIPS" @click="addRow"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-default bg-primary-default/5 rounded-md border border-primary-default/20 hover:bg-primary-default/10 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            <Plus class="w-4 h-4" aria-hidden="true" />
            {{ t('forms.trip.fields.tips.add') }}
        </button>
    </div>
</template>
