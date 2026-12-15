<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'

defineProps({
    // Shape: [{ label, value, icon }]; a fact without a label shows its value only. The icon is not shown here.
    facts: { type: Array, default: () => [] },
});

// Whether the facts run on below the bottom of the list, which has a maximum height from laptop up: a fade over the
// bottom edge then shows there is more. Checked on scroll and whenever the list changes size, as with the window.
const list = ref(null)
const moreBelow = ref(false)
let listObserver = null

function updateMoreBelow() {
    const el = list.value
    moreBelow.value = el.scrollHeight - el.scrollTop - el.clientHeight > 1
}

onMounted(() => {
    if (!list.value) return

    listObserver = new ResizeObserver(updateMoreBelow)
    listObserver.observe(list.value)
})

onBeforeUnmount(() => {
    listObserver?.disconnect()
})
</script>

<template>
    <!-- At the top of the sidebar card: the heading, what the page puts below it (the default slot), then a row per
         fact, the label left and the value right, divided by a line. The heading is only shown from laptop up, where
         the sidebar is the right column; in the panel below laptop only screen readers get it, as the name of the
         section. -->
    <section v-if="facts?.length" aria-labelledby="trip-key-facts-heading" class="pb-3 laptop:pb-4">
        <h3 id="trip-key-facts-heading" class="sr-only laptop:not-sr-only text-lg font-semibold text-brand-primary laptop:mb-1">
            {{ $t('trip_show.key_facts_heading') }}
        </h3>
        <slot></slot>
        <!-- From laptop up the list scrolls within a height that grows with the window: what the rest of the card needs
             (its margins and padding, the heading, the request button and the headings of the blocks below) is
             roughly 420px, at least 160px of facts stay visible on a low window -->
        <div class="relative">
            <ul ref="list" data-testid="key-facts-list"
                class="text-[15px] laptop:max-h-[max(160px,calc(100vh-theme(header-height.laptop)-420px))] laptop:overflow-y-auto laptop:overscroll-contain"
                @scroll.passive="updateMoreBelow">
                <li v-for="(fact, index) in facts" :key="index"
                    class="flex items-baseline justify-between gap-4 py-2 border-b border-brand-secondary last:border-b-0">
                    <span v-if="fact.label" class="min-w-0 text-brand-light">{{ fact.label }}</span>
                    <span class="min-w-0 ml-auto font-medium text-right text-brand-text">{{ fact.value }}</span>
                </li>
            </ul>
            <!-- The fade over the bottom edge while there is more below -->
            <div data-testid="key-facts-fade" aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-white motion-safe:transition-opacity motion-safe:duration-200"
                :class="moreBelow ? 'opacity-100' : 'opacity-0'"></div>
        </div>
    </section>
</template>
