<script setup>
// The tips of the "over deze reis" section as cards: two in a row from 640px on, one below. Each card comes into view on
// its own, the second of a row a little later.
defineProps({
    // Shape: [{ title, text }], text rich text from the trip's editor, in their order
    tips: {
        type: Array,
        required: true,
    },
})
</script>

<template>
    <ul role="list" class="grid grid-cols-1 min-[640px]:grid-cols-2 gap-5">
        <li v-for="(tip, index) in tips" :key="index" v-reveal="{ delay: index % 2 ? 80 : 0 }"
            class="rounded-[18px] bg-brand-primary/10 p-[22px]">
            <h4 class="mb-2 text-[17px] leading-snug font-semibold text-brand-primary">{{ tip.title }}</h4>
            <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
            <div class="prose prose-brand max-w-none text-[15px] leading-relaxed text-brand-text prose-p:text-[15px] prose-p:leading-relaxed prose-li:text-[15px] [&>:last-child]:mb-0"
                v-html="tip.text"></div>
        </li>
    </ul>
</template>
