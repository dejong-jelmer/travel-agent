<script setup>
// The travel period and the departure dates of the "over deze reis" section, side by side while there is room
defineProps({
    // Shape: [{ label, text }], only the ones filled in; text is plain
    items: {
        type: Array,
        required: true,
    },
})
</script>

<template>
    <dl class="flex flex-wrap gap-x-8 gap-y-5">
        <div v-for="item in items" :key="item.label" class="flex-[1_1_260px]">
            <dt class="font-medium text-brand-primary">{{ item.label }}</dt>
            <dd class="mt-1 text-base leading-[1.8] text-brand-text">{{ item.text }}</dd>
        </div>
    </dl>
</template>
