<script setup>
import { ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { useHeaderVisibility } from '@/Composables/useHeaderVisibility.js';

// The sections of the trip page in page order: the id of the section and the key of its label. An item only shows
// when its section is on the page.
const ITEMS = [
    { id: 'dag-tot-dag', label: 'trip_show.section_nav.itinerary' },
    { id: 'ontdekken', label: 'trip_show.section_nav.highlights' },
    { id: 'voor-wie', label: 'trip_show.section_nav.for_whom' },
    { id: 'wat-zit-erbij', label: 'trip_show.section_nav.included' },
    { id: 'over-deze-reis', label: 'trip_show.section_nav.about' },
    { id: 'veelgestelde-vragen', label: 'trip_show.section_nav.faq' },
];

// Filled once mounted, when the sections are in the document (on the server it stays empty)
const items = ref([]);
const activeId = ref(null);
const bar = ref(null);
const links = {};
const { hideHeader, showHeader } = useHeaderVisibility();

let observer = null;

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// A pixel value of a CSS variable on :root (set in app.css)
const cssPixels = (name) => parseFloat(getComputedStyle(document.documentElement).getPropertyValue(name)) || 0;

onMounted(() => {
    items.value = ITEMS.filter(item => document.getElementById(item.id));

    // The section in view is the first one in a band from the bottom of the menu to halfway down the window
    const offset = cssPixels('--header-h') + cssPixels('--section-nav-h');
    const visible = new Set();
    observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => entry.isIntersecting ? visible.add(entry.target.id) : visible.delete(entry.target.id));
        const first = items.value.find(item => visible.has(item.id));
        if (first) activeId.value = first.id;
    }, { rootMargin: `-${offset}px 0px -50% 0px` });

    items.value.forEach(item => observer.observe(document.getElementById(item.id)));
});

// Whether the items run on past the left or the right edge of the bar: a fade over that edge then shows there is more,
// as with the key facts in the sidebar. Checked on scroll and whenever the bar changes size, as with the window. The
// bar only renders once the items are known, so it is observed from when it appears.
const moreLeft = ref(false);
const moreRight = ref(false);
let barObserver = null;

function updateEdges() {
    const el = bar.value;
    if (!el) return;
    moreLeft.value = el.scrollLeft > 1;
    moreRight.value = el.scrollWidth - el.scrollLeft - el.clientWidth > 1;
}

watch(bar, (el) => {
    barObserver?.disconnect();
    if (!el) return;
    barObserver = new ResizeObserver(updateEdges);
    barObserver.observe(el);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    barObserver?.disconnect();
});

// The active item scrolls to the middle of the bar, so it stays visible when the items do not fit
watch(activeId, async (id) => {
    await nextTick();
    const link = links[id];
    if (!link || !bar.value) return;

    bar.value.scrollTo({
        left: link.offsetLeft - (bar.value.clientWidth - link.offsetWidth) / 2,
        behavior: reduceMotion() ? 'auto' : 'smooth',
    });
});

// A smooth jump unless the visitor prefers reduced motion. The scroll-margin-top of the section keeps its heading
// below the menu. As with a native jump, the hash lands in the address bar (keeping Inertia's history state) and the
// focus moves to the section, so a keyboard user continues from there. On a phone the site header gives way on the
// way down and comes back on the way up: it is moved first, so the scroll margin already counts with where it ends up.
function jump(event, id) {
    const target = document.getElementById(id);
    if (!target) return;

    event.preventDefault();
    if (target.getBoundingClientRect().top > 0) hideHeader();
    else showHeader();
    target.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
    history.replaceState(history.state, '', `#${id}`);
    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
}
</script>

<template>
    <!-- Sticks below the site header within the content column; opaque, so the page does not show through. The bar is
         as high as --section-nav-h (app.css), the hairline included. The items stay on one line and scroll sideways
         without a visible scrollbar. When the site header slides out of view on a phone, --header-h drops to 0 and the
         bar moves up with it, in the header's time. -->
    <nav v-if="items.length" :aria-label="$t('trip_show.section_nav.label')"
        class="sticky top-[var(--header-h)] z-10 h-[var(--section-nav-h)] bg-brand-background border-b border-brand-primary/15 motion-safe:transition-[top] motion-safe:duration-300">
        <ul ref="bar"
            class="relative flex h-full overflow-x-auto overscroll-x-contain whitespace-nowrap [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            @scroll.passive="updateEdges">
            <li v-for="item in items" :key="item.id" class="shrink-0">
                <a :ref="(el) => links[item.id] = el" :href="`#${item.id}`"
                    :aria-current="item.id === activeId ? 'true' : null"
                    class="flex items-center h-full px-3 border-y-2 border-transparent text-[15px] leading-[22px] font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-primary"
                    :class="item.id === activeId ? 'text-brand-primary border-b-brand-primary' : 'text-brand-light hover:text-brand-primary'"
                    @click="jump($event, item.id)">
                    {{ $t(item.label) }}
                </a>
            </li>
        </ul>
        <!-- The fades over the edges while there is more that way, in the colour of the bar, above its hairline -->
        <div data-testid="section-nav-fade-left" aria-hidden="true"
            class="pointer-events-none absolute inset-y-0 left-0 w-12 bg-gradient-to-r from-brand-background motion-safe:transition-opacity motion-safe:duration-200"
            :class="moreLeft ? 'opacity-100' : 'opacity-0'"></div>
        <div data-testid="section-nav-fade-right" aria-hidden="true"
            class="pointer-events-none absolute inset-y-0 right-0 w-12 bg-gradient-to-l from-brand-background motion-safe:transition-opacity motion-safe:duration-200"
            :class="moreRight ? 'opacity-100' : 'opacity-0'"></div>
    </nav>
</template>
