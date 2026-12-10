<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { ChevronRight, ChevronDown, MessageCircle, Route, Users } from '@lucide/vue';
import { Disclosure, DisclosureButton, DisclosurePanel } from '@headlessui/vue'
import { useI18n } from 'vue-i18n'
import HistoricTown from '@/Icons/HistoricTownIcon.vue';
import HistoricCity from '@/Icons/HistoricCityIcon.vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true
    },
    // Shape: [{ key, title, html, variant, image_id }], the description split on its H2 headings, variant light or
    // dark, image_id the gallery image shown next to the section or null
    descriptionSections: {
        type: Array,
        default: () => []
    },
    // Shape: [{ title, description, category, icon, label }], the highlights ready for display, see TripHighlights
    highlights: {
        type: Array,
        default: () => []
    },
    // The heading above the highlights: the trip's own or the default one, always filled by the server
    highlightsHeading: {
        type: String,
        required: true
    },
    // Shape: [{ id, type, day_from, day_to, title, description, accommodation_label, remark, image }], the itinerary
    // ready for display, see TripItinerary
    itinerary: {
        type: Array,
        default: () => []
    },
    // Shape: [{ id, quote, paragraphs, author_name, author_context, travelled_in, photo, link_url, link_label }], the
    // published testimonials ready for display, see TripTestimonials
    testimonials: {
        type: Array,
        default: () => []
    },
    // Shape: [{ id, question, answer }], the frequently asked questions of the trip in their order, see TripFaq
    faqs: {
        type: Array,
        default: () => []
    },
    // Shape: see RelatedStories. The published stories that go with this trip, newest first
    stories: {
        type: Array,
        default: () => []
    },
    // Shape: see TripDepartures. The departures of a group trip that can still be requested, empty for an individual trip
    departures: {
        type: Array,
        default: () => []
    },
    // Shape: { total, items }, what a booking on a departure pays once on top of the price per person
    departureFees: {
        type: Object,
        default: () => ({ total: 0, items: {} })
    },
    tripItems: Object,
    practicalSections: Object,
    travelInfoSections: Object,
    breadcrumbs: Array
})

const { t } = useI18n()

// Modal
const requestModalOpen = ref(false)

// A group trip is requested on one of its departures; the one a visitor picked in the list is kept for the form
const isGroupTrip = computed(() => props.trip.format === 'group')
const requestedDeparture = ref(null)

function requestDeparture(departure) {
    requestedDeparture.value = departure
    requestModalOpen.value = true
}

// The other buttons open the form without a departure picked
function openRequest() {
    requestedDeparture.value = null
    requestModalOpen.value = true
}

// On a group trip those buttons are links to the departures instead (#departure-dates, which works without script
// too): a smooth scroll unless the visitor prefers reduced motion, then the focus on the heading of the block, so a
// keyboard user continues from there
function jumpToDepartures(event) {
    const target = document.getElementById('departure-dates')
    if (!target) return

    event.preventDefault()
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' })
    document.getElementById('trip-departures-heading')?.focus({ preventScroll: true })
}

// LightBox, opening from the gallery buttons
const lightboxRef = ref(null)
const thumbnails = []
const openLightbox = (index) => {
    lightboxRef.value?.open(index, thumbnails)
}

// Rendered slide width per breakpoint (screens.js), following the layout around the HorizontalSlider: the page
// padding (px-4, tablet:px-6), from laptop on the two-thirds column (grid-cols-3, gap-12, max-w-screen-desktop),
// the card border and padding (BaseCard compact, p-6) and the default slide width of HorizontalSlider (84% on
// phones, from tablet on a third of the width minus two 12px gaps). Update this when that layout changes.
const gallerySizes = '(min-width: 1350px) 259px, (min-width: 900px) calc(22.2vw - 41px), (min-width: 600px) calc(33.3vw - 41px), calc(84vw - 69px)'

// Inquiry card tabs
const activeCardTab = ref('about')
const cardTabs = computed(() => [
    { id: 'about', label: t('trip_show.card_tabs.about') },
    { id: 'practical', label: t('trip_show.card_tabs.practical') }
])

const inquiryCard = ref(null)
const cardNav = ref(null)
const openCardTab = (id) => {
    activeCardTab.value = id
    // Below laptop the tabs are fixed at the bottom of the window, away from the card: bring the card into view
    if (getComputedStyle(cardNav.value).position === 'fixed') {
        inquiryCard.value?.$el.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
}

// Sidebar: sticky from laptop up, but only while it fits in the window below its top offset. When the whole sidebar
// is too tall, only the part from the divider above 'Plan this trip' sticks: the sidebar is pulled up by the height
// of the tabs, so those scroll away. When even that part does not fit, it scrolls along with the page.
// Re-checked whenever its height changes (tab switch, country info) or the window resizes.
const sidebar = ref(null)
const planStart = ref(null)
const sidebarSticky = ref(false)
const SIDEBAR_BOTTOM_GAP = 16
// Pixels the sticky offset is pulled up, set as --sidebar-pull (negative) on the sidebar, see its top class
let sidebarPull = 0

const updateSidebarFits = async () => {
    const el = sidebar.value
    // The top offset comes from the laptop:top-[...] class, which includes the pull; below laptop it is 'auto' and
    // sticky does not apply
    const top = (parseFloat(getComputedStyle(el).top) || 0) + sidebarPull
    const room = window.innerHeight - SIDEBAR_BOTTOM_GAP - top
    const tabsHeight = Math.round(planStart.value.getBoundingClientRect().top - el.getBoundingClientRect().top)

    let sticky = true
    let pull = 0
    if (el.offsetHeight > room) {
        pull = tabsHeight
        sticky = el.offsetHeight - tabsHeight <= room
    }
    if (!sticky) {
        pull = 0
    }
    if (sticky === sidebarSticky.value && pull === sidebarPull) {
        return
    }

    // A stuck sidebar that loses its tabs or stops sticking at all drops back to the top of its column, far above the
    // window when the page is scrolled down. Scroll the page along so it stays where it was and the tab just clicked
    // stays in view. A change in the pull of an already pulled sidebar keeps the divider in place, so needs no scroll.
    const lostSticky = sidebarSticky.value && (!sticky || (pull > 0 && sidebarPull === 0))
    const topBefore = el.getBoundingClientRect().top
    sidebarPull = pull
    el.style.setProperty('--sidebar-pull', `${-pull}px`)
    sidebarSticky.value = sticky
    if (lostSticky) {
        await nextTick()
        window.scrollBy({ top: el.parentElement.getBoundingClientRect().top - topBefore, behavior: 'instant' })
    }
}

let sidebarObserver = null
onMounted(() => {
    sidebarObserver = new ResizeObserver(updateSidebarFits)
    sidebarObserver.observe(sidebar.value)
    window.addEventListener('resize', updateSidebarFits)
})
onBeforeUnmount(() => {
    sidebarObserver?.disconnect()
    window.removeEventListener('resize', updateSidebarFits)
})

const hasCountryInfo = computed(() =>
    props.trip.destinations?.some(destination =>
        Object.keys(props.travelInfoSections ?? {}).some(key => destination.travel_info?.[key])
    ) ?? false
)

const hasKeyFacts = computed(() => props.trip.key_facts?.length > 0)

// The traits of the trip with their explanation: the format only when it is pointed out (format_display is null for an
// individual trip, see Trip::formatDisplay()), then the type. The format comes first, as on the trip card. The icons are keyed by the enum values of TripType and
// TripFormat; a value missing here is shown without an icon.
const TRAIT_ICONS = {
    city_trip: HistoricCity,
    single_base: HistoricTown,
    tour: Route,
    group: Users,
}
const traits = computed(() => [props.trip.format_display, props.trip.type_display].filter(Boolean))

// The first section of the description opens the page next to the key facts, the others get a card each
const leadSection = computed(() => props.descriptionSections[0] ?? null)
// A card can have a photo from the gallery next to it, with the same alt text as in the slider. The photos alternate
// between left and right, starting left, counting only the sections that have one.
const storySections = computed(() => {
    let photoCount = 0

    return props.descriptionSections.slice(1).map((section) => {
        const index = props.trip.images?.findIndex(image => image.id === section.image_id) ?? -1
        if (index === -1) {
            return { ...section, image: null }
        }

        return {
            ...section,
            image: props.trip.images[index],
            imageAlt: t('trip_show.gallery_image_alt', { trip: props.trip.name, position: index + 1 }),
            imageSide: photoCount++ % 2 === 0 ? 'left' : 'right',
        }
    })
})

// A message sent from this page starts with the trip filled in, ending on a space so the visitor types on after the colon
const tripMessage = computed(() => `${t('socials.trip_message', { trip: props.trip.name })} `)

const contactUrl = computed(() => {
    const params = new URLSearchParams({ reis: props.trip.slug })

    return `?${params.toString()}#contact`
})

</script>

<template>
    <Layout>
        <template v-slot:hero>
            <!-- Hero Section -->
            <TripHero :trip="trip" />

        </template>
        <DecorativeLine />
        <!-- Main Content -->
        <div
            class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto mb-1 tablet:mb-8 desktop:mb-10 px-4 tablet:px-6 pt-4 tablet:pt-6 laptop:pt-8 pb-32 tablet:pb-12 laptop:pb-0 bg-brand-background">
            <PageBreadcrumbs :items="breadcrumbs" class="mb-4 laptop:mb-6" />
            <div class="grid grid-cols-1 laptop:grid-cols-3 gap-12">
                <!-- Left Column - Main Content -->
                <div class="laptop:col-span-2 space-y-12">

                    <!-- First description section, key facts & gallery -->
                    <BaseCard padding="compact" aria-labelledby="trip-about-heading">
                        <SectionHeader as="p" id="trip-about-heading">{{ t('trip_show.about_trip', { trip: trip.name }) }}</SectionHeader>

                        <!-- First description section and key facts: stacked on smaller screens, 60/40 from laptop up.
                             Whichever is missing leaves the other at full width. -->
                        <div v-if="leadSection || hasKeyFacts"
                            :class="['grid grid-cols-1 gap-6 mb-6 laptop:gap-8 laptop:items-start', leadSection && hasKeyFacts ? 'laptop:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]' : '']">
                            <div v-if="leadSection">
                                <h2 v-if="leadSection.title" class="text-[26px] font-semibold text-brand-primary mb-4">
                                    {{ leadSection.title }}
                                </h2>
                                <div class="prose prose-brand max-w-[68ch]" v-html="leadSection.html"></div>
                            </div>
                            <TripKeyFacts :facts="trip.key_facts" />
                        </div>

                        <HorizontalSlider :items="trip.images" :label="t('trip_show.gallery_label', { trip: trip.name })">
                            <template #default="{ item, index, loaded }">
                                <!-- The slider clips anything outside the photos, so the focus outline is drawn inside -->
                                <button type="button" :ref="(el) => thumbnails[index] = el" aria-haspopup="dialog"
                                    class="block w-full rounded-xl cursor-zoom-in focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-brand-accent"
                                    @click="openLightbox(index)">
                                    <ResponsiveImage :image="item" :sizes="gallerySizes" :deferred="!loaded"
                                        :alt="t('trip_show.gallery_image_alt', { trip: trip.name, position: index + 1 })"
                                        class="w-full aspect-[4/3] tablet:aspect-[4/5] object-cover rounded-xl" />
                                </button>
                            </template>
                        </HorizontalSlider>
                        <LightBox ref="lightboxRef" :images="trip.images" />
                    </BaseCard>

                    <!-- Other description sections, a card each -->
                    <div v-if="storySections.length" class="space-y-8">
                        <TripStorySection v-for="section in storySections" :key="section.key" :section="section"
                            :variant="section.variant" :guide="section.guide" :question-message="tripMessage"
                            :image="section.image" :image-alt="section.imageAlt"
                            :image-side="section.imageSide" />
                    </div>

                    <!-- The departures of a group trip: after the story, before the day-by-day itinerary -->
                    <TripDepartures v-if="isGroupTrip" v-reveal :departures="departures" :fees="departureFees" :trip-name="trip.name"
                        @request="requestDeparture" />

                    <!-- Itinerary -->
                    <TripItinerary :items="itinerary" />

                    <!-- Highlights -->
                    <TripHighlights :highlights="highlights" :heading="highlightsHeading" />

                    <!-- Inclusions & Exclusions -->
                    <TripItems v-reveal :trip-items="tripItems" />

                    <!-- Testimonials: right before the guide and the plan, as the last nudge before a request -->
                    <TripTestimonials :testimonials="testimonials" />

                    <!-- Plan this trip: who arranges it, then how a request goes and the request button -->
                    <div class="space-y-8">
                        <TripGuide v-reveal :trip-name="trip.name" />
                        <TripPlanSteps v-reveal :is-group-trip="isGroupTrip" @request="openRequest"
                            @choose-departure="jumpToDepartures" />
                    </div>

                    <!-- Frequently asked questions: after the plan, as reference once the request has been pointed out -->
                    <TripFaq :faqs="faqs" />

                    <!-- Stories that go with this trip -->
                    <RelatedStories v-reveal :stories="stories" />
                </div>

                <!-- Right Column - Booking Sidebar -->
                <div class="laptop:col-span-1">
                    <!-- top: 16px below the sticky header (header-height in tailwind.config.js), minus the pull set by
                         updateSidebarFits; sticky only while it fits, see there -->
                    <div ref="sidebar"
                        class="space-y-6 laptop:top-[calc(theme(header-height.laptop)+16px+var(--sidebar-pull,0px))]"
                        :class="{ 'laptop:sticky': sidebarSticky }">
                        <!-- Inquiry Card -->
                        <BaseCard ref="inquiryCard" padding="none" class="overflow-hidden scroll-mt-[125px]">
                            <!-- Tab Headers: rendered once. Below laptop they are fixed at the bottom of the window,
                                 right above the CTA bar (h-16), from laptop on they head the card. -->
                            <nav ref="cardNav"
                                class="flex bg-white border-b border-brand-accent/20 fixed inset-x-0 bottom-16 z-40 border-t border-t-brand-primary/20 shadow-lg laptop:static laptop:border-t-0 laptop:shadow-none">
                                <button v-for="tab in cardTabs" :key="tab.id" @click="openCardTab(tab.id)"
                                    :class="[
                                        'flex-1 px-4 py-3 text-center text-sm font-medium transition-colors',
                                        activeCardTab === tab.id
                                            ? 'text-brand-primary bg-brand-earth/10 border-b-2 border-brand-accent'
                                            : 'text-brand-light hover:text-brand-primary hover:bg-white'
                                    ]">
                                    {{ tab.label }}
                                </button>
                            </nav>

                            <!-- The section heading of the practical tab, so its h3s fall under it in the outline instead
                                 of under the last h2 of the main column. Hidden: the active tab above already says it.
                                 Outside the tab content, where it would add a space-y gap above the first block. -->
                            <h2 v-if="activeCardTab === 'practical'" class="sr-only">
                                {{ t('trip_show.card_tabs.practical') }}
                            </h2>

                            <!-- Tab Content -->
                            <div class="p-6 space-y-2 laptop:space-y-4">
                                <template v-if="activeCardTab === 'about'">
                                    <p class="flex flex-col space-y-1 text-base text-brand-text mt-1">
                                        <span class="font-bold">
                                            {{ trip.is_expected
                                                ? (isGroupTrip ? t('trip_show.inquiry.expected_group') : t('trip_show.inquiry.expected'))
                                                : t('trip_show.inquiry.price_from', { price: trip.price_formatted }) }}
                                        </span>
                                        <span>
                                            {{ trip.destinations_formatted }}
                                        </span>
                                        <span>
                                            {{ t('trip_show.inquiry.duration_label', { duration: trip.duration }) }}
                                        </span>
                                    </p>

                                    <!-- What kind of trip it is, with a short explanation -->
                                    <ul v-if="traits.length" class="space-y-4 pt-2">
                                        <li v-for="trait in traits" :key="trait.value" class="flex items-start gap-3">
                                            <component :is="TRAIT_ICONS[trait.value]" v-if="TRAIT_ICONS[trait.value]"
                                                class="w-5 h-5 mt-0.5 shrink-0 text-brand-primary" aria-hidden="true" />
                                            <div class="min-w-0">
                                                <p class="text-base font-semibold text-brand-primary">{{ trait.label }}</p>
                                                <p class="text-sm leading-relaxed text-brand-light">{{ trait.description }}</p>
                                            </div>
                                        </li>
                                    </ul>
                                </template>

                                <template v-else-if="activeCardTab === 'practical'">
                                    <template v-for="(label, key) in practicalSections" :key="key">
                                        <div v-if="trip.practical_info?.[key]" >
                                            <h3 class="text-base tablet:text-lg font-semibold text-brand-primary">
                                                {{ label }}
                                            </h3>
                                            <div class="prose prose-brand max-w-none"
                                                v-html="trip.practical_info[key]"></div>
                                        </div>
                                    </template>

                                    <!-- Country info -->
                                    <Disclosure v-if="hasCountryInfo" v-slot="{ open }" as="div" class="pt-2">
                                        <h3 class="text-base tablet:text-lg font-semibold text-brand-primary">
                                            <DisclosureButton
                                                class="w-full flex items-center justify-between gap-2 text-left hover:text-brand-accent transition-colors">
                                                {{ t('trip_show.country_heading') }}
                                                <ChevronDown :class="open ? 'rotate-180' : ''"
                                                    class="w-5 h-5 flex-shrink-0 transition-transform" />
                                            </DisclosureButton>
                                        </h3>
                                        <DisclosurePanel class="mt-2">
                                            <TripTravelInfo :destinations="trip.destinations"
                                                :travel-info-sections="travelInfoSections" />
                                        </DisclosurePanel>
                                    </Disclosure>

                                    <!-- Empty state -->
                                    <p v-if="!hasCountryInfo && (!trip.practical_info || !Object.values(trip.practical_info).some(v => v))"
                                        class="text-brand-light text-center py-8">
                                        {{ t('trip_show.tab_content.practical_placeholder') }}
                                    </p>
                                </template>
                            </div>

                            <div ref="planStart" class="px-6 space-y-2 laptop:space-y-3">
                                <div class="border-t border-brand-accent/20" role="presentation"></div>
                                <!-- A label, not a heading: the section heading 'Plan this trip' is the h2 in TripPlanSteps -->
                                <p class="text-base tablet:text-lg font-semibold text-brand-primary mb-2">
                                    {{ t('trip_show.inquiry.title') }}
                                </p>
                                <p class="text-base text-brand-text leading-relaxed">
                                    {{ isGroupTrip ? t('trip_show.inquiry.explanation_group') : t('trip_show.inquiry.explanation') }}
                                </p>
                            </div>
                            <div class="p-6 space-y-6">




                                <!-- CTA buttons -->
                                <div class="space-y-3">
                                    <div class="block">
                                        <Button v-if="isGroupTrip" href="#departure-dates" @click="jumpToDepartures"
                                            class="w-full flex justify-center items-center">
                                            {{ t('trip_show.inquiry.cta_choose_departure') }}
                                        </Button>
                                        <Button v-else @click="openRequest"
                                            class="w-full flex justify-center items-center">
                                            {{ t('trip_show.inquiry.cta_make_request') }}
                                        </Button>
                                    </div>
                                </div>

                                <!-- Direct contact -->
                                <div class="border-t border-brand-accent/20 pt-4">
                                    <!-- All ways to reach me in one menu, the contact form with the trip filled in. Opens
                                         upward and as wide as the card: the card clips what sticks out. -->
                                    <MessageMenu :message="tripMessage" :contact-form-url="contactUrl" placement="top"
                                        align="stretch"
                                        button-class="flex items-center gap-2 text-sm text-brand-text hover:text-brand-primary hover:underline transition-colors rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                                        <MessageCircle class="w-4 h-4 text-brand-primary flex-shrink-0" aria-hidden="true" />
                                        {{ t('socials.trip_question') }}
                                    </MessageMenu>
                                </div>
                            </div>
                        </BaseCard>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fixed bottom CTA: mobile + tablet only. The card tabs sit right above it (bottom-16), see there. -->
        <div class="fixed bottom-0 left-0 right-0 z-40 h-16 laptop:hidden bg-white">
            <div class="flex items-center gap-1 px-2 h-full">
                <Button :href="isGroupTrip ? '#departure-dates' : null"
                    @click="isGroupTrip ? jumpToDepartures($event) : openRequest()"
                    class="w-full flex justify-center items-center gap-1 group">
                    {{ isGroupTrip ? t('trip_show.inquiry.cta_choose_departure') : t('trip_show.inquiry.cta_make_request') }}
                    <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform duration-300" />
                </Button>

            </div>
        </div>

        <!-- Above the fixed bottom nav on phones and tablets -->
        <MessageButton raised :message="tripMessage" />
    </Layout>
    <Modal :open="requestModalOpen" @close="requestModalOpen = false">
        <TripRequestForm :trip="trip" :departures="departures" :departure="requestedDeparture"
            @submitted="requestModalOpen = false" />
    </Modal>
</template>
