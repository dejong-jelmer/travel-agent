<script setup>
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { parseAmount } from '@/Support/money.js';

// An amount in euros. A text field, because what a number field makes of "423,6" or "1.012,60" depends on the browser
// and on the language of the page: no value at all, or another amount.
const props = defineProps({
    // What the arrow keys add or take off
    step: { type: Number, default: null },
    feedback: { type: String, default: null },
});

// NaN for text that is not an amount
const amount = defineModel({ type: [Number, String], default: null });

const { t, locale } = useI18n();

const toText = (value) => value === null || value === '' || Number.isNaN(value)
    ? ''
    : new Intl.NumberFormat(locale.value, { useGrouping: false, maximumFractionDigits: 2 }).format(value);

const text = ref(toText(amount.value));

// Leave the text alone while it is typed, and follow an amount that comes from outside
watch(amount, (value) => {
    if (!Object.is(value, parseAmount(text.value))) text.value = toText(value);
});

const message = computed(() =>
    props.feedback || (Number.isNaN(amount.value) ? t('validation.errors.invalid_amount') : null));

function type(value) {
    text.value = value;
    amount.value = parseAmount(value);
}

// To the next multiple of the step, like the arrow keys in a number field
function stepBy(direction) {
    if (!props.step) return;

    const steps = (Number(amount.value) || 0) / props.step;
    amount.value = Math.max(0, direction > 0 ? Math.floor(steps) + 1 : Math.ceil(steps) - 1) * props.step;
}
</script>

<template>
    <!-- Input puts its listeners on two elements, so stop the event at the first -->
    <Input type="text" inputmode="decimal" :model-value="text" :feedback="message" @update:model-value="type"
        @keydown.up.prevent.stop="stepBy(1)" @keydown.down.prevent.stop="stepBy(-1)" />
</template>
