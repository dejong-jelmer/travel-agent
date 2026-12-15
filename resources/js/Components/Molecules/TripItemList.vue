<script setup>
import { Check, X, Plus } from '@lucide/vue';

// One kind of item of a trip on a card of its own: what is included, what is not, or what can be added. Renders nothing
// without items.
const props = defineProps({
    heading: { type: String, required: true },
    // The texts of the items, in their order
    items: { type: Array, default: () => [] },
    // included, excluded or optional: sets the card and the icon in front of each item
    variant: {
        type: String,
        required: true,
        validator: (value) => ['included', 'excluded', 'optional'].includes(value),
    },
});

// Included on white with a soft shadow, excluded on sand, optional on white with an amber line on top, as a different
// kind of thing rather than a third list of the same sort
const VARIANTS = {
    included: { card: 'bg-white shadow-[0_6px_22px_rgba(30,45,61,0.08)]', icon: Check, iconClass: 'text-brand-accent' },
    excluded: { card: 'bg-brand-secondary', icon: X, iconClass: 'text-brand-light' },
    optional: { card: 'bg-white', icon: Plus, iconClass: 'text-brand-primary' },
};

const look = VARIANTS[props.variant];
</script>

<template>
    <!-- The heading carries the meaning, so the list reads the same without its colours and icons. role="list" keeps
         the list a list for VoiceOver, which drops it with list-style: none. -->
    <div v-if="items.length" class="rounded-[22px] p-7" :class="look.card">
        <h3 class="mb-3 text-[20px] leading-tight text-brand-primary">{{ heading }}</h3>
        <ul role="list" class="list-none">
            <li v-for="(item, index) in items" :key="index" class="flex items-start gap-2.5 text-[15px] leading-[1.9] text-brand-text">
                <!-- mt-1.5 centres the 16px icon on the first line of the item -->
                <component :is="look.icon" class="w-4 h-4 mt-1.5 shrink-0" :class="look.iconClass" aria-hidden="true" />
                <span>{{ item }}</span>
            </li>
        </ul>
    </div>
</template>
