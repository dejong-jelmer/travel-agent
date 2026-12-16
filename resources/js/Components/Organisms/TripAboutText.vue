<script setup>
// A block of rich text of the "over deze reis" section under its own heading, such as the outward journey or the
// local transport. The html is rich text from the trip's editor.
defineProps({
    title: {
        type: String,
        required: true,
    },
    html: {
        type: String,
        required: true,
    },
})
</script>

<template>
    <div>
        <h3 class="mb-3 text-lg laptop:text-xl leading-snug font-semibold text-brand-primary">{{ title }}</h3>
        <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
        <div class="prose prose-brand max-w-none text-base leading-[1.8] prose-p:text-base prose-p:leading-[1.8] prose-li:leading-[1.8] [&>:last-child]:mb-0"
            v-html="html"></div>
    </div>
</template>
