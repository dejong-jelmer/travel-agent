<script setup>
import { ref } from 'vue'
import { GripVertical, Plus } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { useRowKeys, useSortableList } from '@/Composables/useSortableList.js'

const { t } = useI18n()

// The practical facts of a destination in its form, shown in the "praktisch in" block of the trip page
const props = defineProps({
    // Shape: [{ label, value }] in display order. Edited in place, as the form holds it; the server saves this order.
    facts: {
        type: Array,
        default: () => [],
    },
    errors: {
        type: Object,
        default: null,
    },
})

// Keep in sync with Destination::MAX_PRACTICAL_FACTS, MAX_PRACTICAL_FACT_LABEL_LENGTH and MAX_PRACTICAL_FACT_VALUE_LENGTH
const MAX_FACTS = 4
const LABEL_MAX_LENGTH = 24
const VALUE_MAX_LENGTH = 140

const keyOf = useRowKeys()

function addRow() {
    if (props.facts.length < MAX_FACTS) {
        props.facts.push({ label: '', value: '' })
    }
}

const list = ref(null)
useSortableList(list, '.fact-handle', () => props.facts)
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-2 border-b border-gray-200 pb-2">
            <h3 class="font-semibold text-gray-800">{{ t('forms.destination.fields.practical_facts.label') }}</h3>
            <span class="text-xs text-gray-700/50">
                {{ t('forms.destination.fields.practical_facts.count', { count: facts.length, max: MAX_FACTS }) }}
            </span>
        </div>
        <p class="text-xs text-gray-700/30">{{ t('forms.destination.fields.practical_facts.help') }}</p>

        <FormFeedback v-if="errors?.practical_facts" :message="errors.practical_facts" />

        <ol v-if="facts.length" ref="list" class="space-y-3">
            <li v-for="(fact, index) in facts" :key="keyOf(fact)" class="p-4 bg-gray-50 rounded-md border border-gray-200 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="fact-handle p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                            :title="t('forms.destination.fields.practical_facts.drag')">
                            <GripVertical class="w-4 h-4" aria-hidden="true" />
                        </span>
                        <span class="text-sm font-medium text-gray-700">
                            {{ t('forms.destination.fields.practical_facts.item', { n: index + 1 }) }}
                        </span>
                    </div>
                    <DeleteButton @delete="facts.splice(index, 1)" />
                </div>
                <Input type="text" :name="`practical_facts.${index}.label`"
                    :label="t('forms.destination.fields.practical_facts.label_field')"
                    :placeholder="t('forms.destination.fields.practical_facts.label_placeholder')"
                    :required="true" :maxlength="LABEL_MAX_LENGTH" v-model="fact.label"
                    :feedback="errors?.[`practical_facts.${index}.label`]" />
                <TextArea :name="`practical_facts.${index}.value`"
                    :label="t('forms.destination.fields.practical_facts.value')"
                    :required="true" :rows="2" :maxlength="VALUE_MAX_LENGTH" v-model="fact.value"
                    :feedback="errors?.[`practical_facts.${index}.value`]" />
            </li>
        </ol>

        <p v-else class="text-sm text-gray-700/40">{{ t('forms.destination.fields.practical_facts.empty') }}</p>

        <button type="button" :disabled="facts.length >= MAX_FACTS" @click="addRow"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-default bg-primary-default/5 rounded-md border border-primary-default/20 hover:bg-primary-default/10 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            <Plus class="w-4 h-4" aria-hidden="true" />
            {{ t('forms.destination.fields.practical_facts.add') }}
        </button>
    </div>
</template>
