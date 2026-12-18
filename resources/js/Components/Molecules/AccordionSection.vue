<script setup>
import { ref, useId } from 'vue'
import { ChevronDown } from '@lucide/vue'

// One block of an accordion: a heading with a button that opens and closes the panel below it. Every section keeps its
// own state, so several can be open at once. The panel stays in the DOM while closed, hidden, so it can slide open and
// closed; without motion when the visitor prefers reduced motion. Not Headless UI's Disclosure (as in Accordion): that
// leaves aria-controls off the button of a closed section, whose panel it does not render.
const props = defineProps({
    title: { type: String, required: true },
    defaultOpen: { type: Boolean, default: false },
})

const open = ref(props.defaultOpen)

// useId gives the same ids on the server and in the browser, so the server-rendered page hydrates without mismatches
const id = useId()
const buttonId = `${id}-button`
const panelId = `${id}-panel`
</script>

<template>
    <div>
        <h2>
            <button :id="buttonId" type="button" :aria-expanded="open" :aria-controls="panelId" @click="open = !open"
                class="w-full min-h-[44px] flex items-center justify-between gap-3 px-4 py-2.5 text-left text-base font-semibold text-brand-primary border rounded-xl transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary"
                :class="open ? 'bg-brand-secondary border-brand-secondary' : 'bg-white border-brand-primary/20 hover:border-brand-primary/50'">
                {{ title }}
                <ChevronDown class="w-5 h-5 shrink-0 motion-safe:transition-transform motion-safe:duration-200"
                    :class="{ 'rotate-180': open }" aria-hidden="true" />
            </button>
        </h2>
        <!-- Grid rows from 0fr to 1fr slide the panel to its own height. Visibility hides the closed panel from the
             keyboard and screen readers, and changes only once the slide is over. -->
        <div :id="panelId" role="region" :aria-labelledby="buttonId"
            class="grid motion-safe:transition-[grid-template-rows,visibility] motion-safe:duration-200"
            :class="open ? 'grid-rows-[1fr] visible' : 'grid-rows-[0fr] invisible'">
            <div class="min-h-0 overflow-hidden">
                <div class="px-1 pt-3 pb-2">
                    <slot></slot>
                </div>
            </div>
        </div>
    </div>
</template>
