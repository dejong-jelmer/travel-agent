<script setup>
defineProps({
    // The heading level, for a page whose main heading has this look
    as: { type: String, default: 'h2' },
})
</script>

<template>
    <component :is="as" class="font-sans text-sm tablet:text-base font-medium uppercase tracking-[0.2em] text-brand-primary mb-6">
        <slot></slot>
    </component>
</template>
