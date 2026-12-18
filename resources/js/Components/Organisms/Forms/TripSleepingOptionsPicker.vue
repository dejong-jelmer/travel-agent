<script setup>
import { computed, ref } from 'vue'
import { GripVertical } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { useSortableList } from '@/Composables/useSortableList.js'

const { t } = useI18n()

// The sleeping options a night train trip offers, in the order of the comparison on the trip page. The options
// themselves are shared by the trips and maintained on their own admin page.
const props = defineProps({
    // The ids of the chosen options, in display order. Edited in place, as the form holds it.
    selected: {
        type: Array,
        default: () => [],
    },
    // Shape: [{ id, name }], every sleeping option
    options: {
        type: Array,
        default: () => [],
    },
    errors: {
        type: Object,
        default: null,
    },
})

const nameOf = (id) => props.options.find(option => option.id === id)?.name ?? ''
const available = computed(() => props.options.filter(option => !props.selected.includes(option.id)))

// The select resets itself after adding, so the next option can be picked right away
const toAdd = ref('')
function add() {
    const id = Number(toAdd.value)
    if (id && !props.selected.includes(id)) {
        props.selected.push(id)
    }
    toAdd.value = ''
}

const list = ref(null)
useSortableList(list, '.sleeping-option-handle', () => props.selected)
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-2 border-b border-gray-200 pb-2">
            <h4 class="font-semibold text-gray-800">{{ t('forms.trip.fields.sleeping_options.label') }}</h4>
            <a :href="route('admin.sleeping-options.index')" target="_blank" rel="noopener"
                class="text-xs text-primary-default underline-offset-4 hover:underline">
                {{ t('forms.trip.fields.sleeping_options.manage') }}
            </a>
        </div>

        <FormFeedback v-if="errors?.sleeping_options" :message="errors.sleeping_options" />

        <ol v-if="selected.length" ref="list" class="space-y-2">
            <li v-for="(id, index) in selected" :key="id"
                class="group flex items-center gap-2 px-3 py-2 bg-gray-50 rounded-md border border-gray-200">
                <span class="sleeping-option-handle p-1 -ml-1 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700"
                    :title="t('forms.trip.fields.sleeping_options.drag')">
                    <GripVertical class="w-4 h-4" aria-hidden="true" />
                </span>
                <span class="flex-1 text-sm text-gray-700">{{ nameOf(id) }}</span>
                <FormFeedback v-if="errors?.[`sleeping_options.${index}`]" :message="errors[`sleeping_options.${index}`]" />
                <DeleteButton @delete="selected.splice(index, 1)" />
            </li>
        </ol>

        <p v-else class="text-sm text-gray-700/40">{{ t('forms.trip.fields.sleeping_options.empty') }}</p>

        <div v-if="available.length" class="flex items-end gap-2">
            <div class="flex-1">
                <label for="sleeping_option_to_add" class="block text-sm text-gray-700 mb-1">
                    {{ t('forms.trip.fields.sleeping_options.add') }}
                </label>
                <select id="sleeping_option_to_add" v-model="toAdd" class="form-input w-full" @change="add">
                    <option value="">{{ t('forms.trip.fields.sleeping_options.choose') }}</option>
                    <option v-for="option in available" :key="option.id" :value="option.id">{{ option.name }}</option>
                </select>
            </div>
        </div>
        <p v-else-if="!options.length" class="text-sm text-gray-700/40">
            {{ t('forms.trip.fields.sleeping_options.none_exist') }}
        </p>
    </div>
</template>
