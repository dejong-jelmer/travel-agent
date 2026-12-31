<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
    modelValue: [String, Number, Array],
    type: String,
    name: String,
    label: String,
    placeholder: String,
    feedback: {
        type: [String, Array],
        required: false,
        default: null,
    },
    required: {
        type: Boolean,
        required: false,
        default: null,
    },
    showLabel: {
        type: Boolean,
        required: false,
        default: true,
    },
});
const emit = defineEmits(['update:modelValue'])

// A number field has no value for text the browser cannot read as a number, while the text stays in the field
const isUnreadable = ref(false)
watch(() => props.modelValue, () => { isUnreadable.value = false })

</script>
<template>
    <div class="grid gap-1">
        <Label class="text-brand-text" v-if="(label && showLabel) || $slots.label" :forField="name" :required="required">
            <slot name="label">{{ label }}</slot>
        </Label>
        <input v-bind="$attrs" :type="type" :id="name" :value="modelValue" @input="emit('update:modelValue', $event.target.value)"
            @blur="isUnreadable = $event.target.validity.badInput"
            class="form-input" :class="!!feedback || isUnreadable ? 'ring-[2px] ring-status-error ring-offset-2 bg-status-error/20' : ''"
            :placeholder="placeholder" :required="required" />
        <FormFeedback v-if="feedback || isUnreadable" :message="feedback || $t('validation.errors.invalid_number')" />
    </div>
</template>
