<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { ChevronUp } from '@lucide/vue'
import screens from '@/screens.js'

// The sidebar of a trip page: the price, a line with the region and the duration, the request button (slot cta) and
// below it the blocks the page passes in the default slot, usually AccordionSections.
//
// From laptop up a card that sticks below the header while the page scrolls. Its height is capped at the window: the
// price and the button stay at the top, the blocks scroll within the card. Chosen over letting go of sticky once the
// card is taller than the window, as that would make the card jump the moment a block is opened, and send the button
// out of view with it.
//
// Below laptop the same card is a panel fixed at the bottom of the window: collapsed it shows only the grip and the
// button, a tap on the grip or a drag upward opens it to at most 80% of the window, with the price and the line above
// the button and the blocks below it. Open, an overlay covers the
// page, which is inert meanwhile, so the focus cannot reach it; a tap on the overlay or Escape closes the panel.
defineProps({
    // The price line, e.g. "Richtprijs €995,- p.p."
    price: { type: String, required: true },
    // The region, country and duration on one line, e.g. "Dordogne, Frankrijk · 6 dagen"
    details: { type: String, default: '' },
})

const { t } = useI18n()

const expanded = ref(false)
const root = ref(null)
const grip = ref(null)
const summaryId = useId()
const sectionsId = useId()

// What is folded away below laptop while the panel is collapsed: the price with its line and the blocks. Grid rows
// from 0fr to 1fr slide it to its own height, as in AccordionSection; visibility hides it from the keyboard and
// screen readers once the slide is over. From laptop up always shown.
const foldClass = computed(() => [
    'grid laptop:grid-rows-[1fr] laptop:visible motion-safe:transition-[grid-template-rows,visibility] motion-safe:duration-300',
    expanded.value ? 'grid-rows-[1fr] visible' : 'grid-rows-[0fr] invisible',
])

function collapse({ focusGrip = false } = {}) {
    expanded.value = false
    if (focusGrip) {
        grip.value?.focus()
    }
}

// The elements made inert while the panel is open: every sibling of the sidebar and of each of its ancestors, so
// everything on the page but the sidebar. Ones that were inert already are left alone, and stay inert after.
let inertElements = []

function setPageInert(inert) {
    if (!inert) {
        inertElements.forEach((element) => { element.inert = false })
        inertElements = []
        return
    }

    for (let node = root.value; node.parentElement && node !== document.body; node = node.parentElement) {
        for (const sibling of node.parentElement.children) {
            if (sibling !== node && !sibling.inert) {
                sibling.inert = true
                inertElements.push(sibling)
            }
        }
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        collapse({ focusGrip: true })
    }
}

// Sync, so the page is usable again as soon as collapse() returns, see the request button
watch(expanded, (open) => {
    setPageInert(open)
    // The page below the overlay does not scroll along with a swipe that runs past the end of the panel
    document.documentElement.classList.toggle('overflow-hidden', open)
    if (open) {
        document.addEventListener('keydown', onKeydown)
    } else {
        document.removeEventListener('keydown', onKeydown)
    }
}, { flush: 'sync' })

// A drag on the grip of more than DRAG_THRESHOLD pixels opens (up) or closes (down) the panel; less counts as a tap,
// which toggles it through the click that follows
const DRAG_THRESHOLD = 24
let dragStartY = null
let dragged = false

function onPointerDown(event) {
    dragStartY = event.clientY
    dragged = false
    // Keeps the pointerup on the grip when the finger has moved off it
    event.currentTarget.setPointerCapture?.(event.pointerId)
}

function onPointerUp(event) {
    if (dragStartY === null) return

    const distance = event.clientY - dragStartY
    dragStartY = null
    if (Math.abs(distance) > DRAG_THRESHOLD) {
        dragged = true
        expanded.value = distance < 0
    }
}

function onGripClick(event) {
    // A click from the keyboard (detail 0) always toggles, one after a drag is already handled
    if (dragged && event.detail !== 0) {
        dragged = false
        return
    }
    expanded.value = !expanded.value
}

// Whether the blocks run on below the bottom of their scroll area: a fade over the bottom edge then shows there is
// more. Checked on scroll and whenever the area or its content changes size, as when a block opens or closes.
const scroller = ref(null)
const moreBelow = ref(false)
let scrollerObserver = null

function updateMoreBelow() {
    const el = scroller.value
    moreBelow.value = el.scrollHeight - el.scrollTop - el.clientHeight > 1
}

// The panel only exists below laptop: close it when the window grows past that, which also lifts the inert page
let laptopQuery = null
const onLaptopChange = (event) => {
    if (event.matches) {
        collapse()
    }
}

onMounted(() => {
    laptopQuery = window.matchMedia(`(min-width: ${screens.laptop})`)
    laptopQuery.addEventListener('change', onLaptopChange)

    scrollerObserver = new ResizeObserver(updateMoreBelow)
    scrollerObserver.observe(scroller.value)
    scrollerObserver.observe(scroller.value.firstElementChild)
})

onBeforeUnmount(() => {
    laptopQuery?.removeEventListener('change', onLaptopChange)
    scrollerObserver?.disconnect()
    if (expanded.value) {
        setPageInert(false)
        document.documentElement.classList.remove('overflow-hidden')
        document.removeEventListener('keydown', onKeydown)
    }
})
</script>

<template>
    <!-- top: 16px below the sticky header (header-height in tailwind.config.js); the card's maximum height leaves 16px
         at the bottom too -->
    <div ref="root" class="laptop:sticky laptop:top-[calc(theme(header-height.laptop)+16px)]">
        <div v-if="expanded" data-testid="sidebar-overlay" class="fixed inset-0 z-[60] bg-brand-text/50 laptop:hidden"
            aria-hidden="true" @click="collapse({ focusGrip: true })"></div>

        <div data-testid="sidebar-panel"
            class="fixed inset-x-0 bottom-0 flex flex-col max-h-[80dvh] bg-white border-t border-brand-primary/20 rounded-t-2xl shadow-[0_-4px_16px_rgba(30,45,61,0.12)] laptop:static laptop:max-h-[calc(100vh-theme(header-height.laptop)-32px)] laptop:border laptop:border-brand-accent/20 laptop:rounded-2xl laptop:shadow-none"
            :class="expanded ? 'z-[60]' : 'z-40'">
            <!-- The grip: a tap or a drag upward opens the panel. Only below laptop, where the blocks are folded away. -->
            <button ref="grip" type="button" data-testid="sidebar-grip" :aria-expanded="expanded"
                :aria-controls="`${summaryId} ${sectionsId}`"
                class="laptop:hidden shrink-0 w-full min-h-[44px] flex flex-col items-center justify-center gap-1 pt-2 pb-1 text-sm font-medium text-brand-primary touch-none rounded-t-2xl focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-primary"
                @pointerdown="onPointerDown" @pointerup="onPointerUp" @pointercancel="dragStartY = null"
                @click="onGripClick">
                <span class="block w-10 h-1 rounded-full bg-brand-light/40" aria-hidden="true"></span>
                <span class="flex items-center gap-1">
                    {{ t('trip_show.sidebar_sections.more_info') }}
                    <ChevronUp class="w-4 h-4 motion-safe:transition-transform motion-safe:duration-200"
                        :class="{ 'rotate-180': expanded }" aria-hidden="true" />
                </span>
            </button>

            <div class="shrink-0 px-4 pb-4 laptop:p-6">
                <div :id="summaryId" data-testid="sidebar-summary" :class="foldClass">
                    <div class="min-h-0 overflow-hidden">
                        <p class="pb-3 laptop:pb-4 space-y-0.5 text-brand-primary">
                            <span class="block text-base laptop:text-lg font-bold">{{ price }}</span>
                            <span v-if="details" class="block text-sm laptop:text-base">{{ details }}</span>
                        </p>
                    </div>
                </div>
                <!-- The button takes the visitor to the form or the departures: the panel closes along. In the capture
                     phase, so the page is no longer inert when the button's own handler moves the focus there. -->
                <div @click.capture="collapse()">
                    <slot name="cta"></slot>
                </div>
            </div>

            <!-- The blocks, below laptop folded away until the panel opens. Their own scroll area in both, as the panel
                 and the card have a maximum height. -->
            <div :id="sectionsId" data-testid="sidebar-sections" class="relative min-h-0" :class="foldClass">
                <div ref="scroller" class="min-h-0 overflow-y-auto overscroll-contain" @scroll.passive="updateMoreBelow">
                    <div class="px-4 pb-4 laptop:px-6 laptop:pb-6 space-y-3">
                        <slot></slot>
                    </div>
                </div>
                <!-- The fade over the bottom edge while there is more below, rounded along the card from laptop up -->
                <div data-testid="sidebar-fade" aria-hidden="true"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-white laptop:rounded-b-2xl motion-safe:transition-opacity motion-safe:duration-200"
                    :class="moreBelow ? 'opacity-100' : 'opacity-0'"></div>
            </div>
        </div>
    </div>
</template>
