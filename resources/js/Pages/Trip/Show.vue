<script setup>
import { ref, computed } from 'vue'
import { Users } from '@lucide/vue';
import { useI18n } from 'vue-i18n'
import HistoricTown from '@/Icons/HistoricTownIcon.vue';
import HistoricCity from '@/Icons/HistoricCityIcon.vue';
import HistoricTour from '@/Icons/HistoricTourIcon.vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true
    },
    // Shape: [{ key, title, html, image_id }], the description split on its H2 headings without the journey section,
    // image_id the gallery image shown next to the section or null
    descriptionSections: {
        type: Array,
        default: () => []
    },
    // Shape: { key, title, html, image_id, variant }, the section about the journey there with the trip's travel mode
    // as variant (see TripJourneySection), or null when none is chosen
    journeySection: {
        type: Object,
        default: null
    },
    // Shape: [{ title, description, category, icon }], the highlights ready for display, see TripHighlights
    highlights: {
        type: Array,
        default: () => []
    },
    // The trip's own heading above the highlights, null for the default one (see TripHighlights)
    highlightsTitle: {
        type: String,
        default: null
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
    // Lists of texts from TripItemService::forDisplay(): what the trip includes, what it does not and what can be
    // added, see TripIncluded
    includedItems: {
        type: Array,
        default: () => []
    },
    excludedItems: {
        type: Array,
        default: () => []
    },
    optionalItems: {
        type: Array,
        default: () => []
    },
    // Shape: { fits, doesNotFit, closingLine }, the "past deze reis bij je" block with the texts of its points; null when
    // the block is switched off. See TripFitPoints
    fitPoints: {
        type: Object,
        default: null
    },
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
// padding (px-4, tablet:px-6), from laptop on the content column next to the 340px sidebar (gap-12,
// max-w-screen-desktop) and the default slide width of HorizontalSlider (84% on phones, from tablet on a third of
// the width minus two 12px gaps). Update this when that layout changes.
const gallerySizes = '(min-width: 1350px) 297px, (min-width: 900px) calc(33.3vw - 153px), (min-width: 600px) calc(33.3vw - 24px), calc(84vw - 27px)'

const hasCountryInfo = computed(() => (props.trip.destinations ?? [])
    .some(destination => Object.keys(props.travelInfoSections ?? {}).some(key => destination.travel_info?.[key]))
)

const hasPracticalInfo = computed(() =>
    Object.keys(props.practicalSections ?? {}).some(key => props.trip.practical_info?.[key])
)

// The top of the sidebar: the price and the duration, then the trip's own key facts
const priceLabel = computed(() => {
    if (!props.trip.is_expected) {
        return t('trip_show.inquiry.price_from', { price: props.trip.price_formatted })
    }

    return isGroupTrip.value ? t('trip_show.inquiry.expected_group') : t('trip_show.inquiry.expected')
})
const sidebarFacts = computed(() => [
    { label: t('trip_show.inquiry.price_label'), value: priceLabel.value },
    { label: t('trip_show.inquiry.duration_heading'), value: t('trip_show.inquiry.duration_label', { duration: props.trip.duration }) },
    ...(props.trip.key_facts ?? []),
])

// The request button in the sidebar, as wide as the card
const ctaClass = 'w-full flex justify-center items-center'

// The traits of the trip with their explanation: the format only when it is pointed out (format_display is null for an
// individual trip, see Trip::formatDisplay()), then the type. The format comes first, as on the trip card. The icons are keyed by the enum values of TripType and
// TripFormat; a value missing here is shown without an icon.
const TRAIT_ICONS = {
    city_trip: HistoricCity,
    single_base: HistoricTown,
    tour: HistoricTour,
    group: Users,
}
const traits = computed(() => [props.trip.format_display, props.trip.type_display].filter(Boolean))

// The first section of the description opens the page as its intro
const leadSection = computed(() => props.descriptionSections[0] ?? null)
// Adds the gallery photo chosen for a section, with the same alt text as in the slider, or null without one
const withImage = (section) => {
    const index = props.trip.images?.findIndex(image => image.id === section.image_id) ?? -1
    if (index === -1) {
        return { ...section, image: null }
    }

    return {
        ...section,
        image: props.trip.images[index],
        imageAlt: t('trip_show.gallery_image_alt', { trip: props.trip.name, position: index + 1 }),
    }
}

// The others get a card each. A card can have a photo from the gallery on top.
const storySections = computed(() => props.descriptionSections.slice(1).map(withImage))
// The journey section can have a photo too, on its right
const journeySection = computed(() => props.journeySection ? withImage(props.journeySection) : null)

// The sections TripSectionNav links to keep the site header and the menu clear when it jumps to them (the heights in
// app.css). The menu moves the focus to the section it jumps to, which needs no outline.
const sectionTargetClass = 'scroll-mt-[calc(var(--header-h)+var(--section-nav-h))] focus:outline-none'

// A message sent from this page starts with the trip filled in, ending on a space so the visitor types on after the colon
const tripMessage = computed(() => `${t('socials.trip_message', { trip: props.trip.name })} `)

</script>

<template>
    <!-- Below laptop the padding below the footer leaves room for the collapsed sidebar panel, so it covers none of
         the footer links at the end of the page -->
    <Layout class="pb-28 laptop:pb-0">
        <template v-slot:hero>
            <!-- Hero Section -->
            <TripHero :trip="trip" />

        </template>
        <DecorativeLine />
        <!-- Main Content -->
        <div
            class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto mb-1 tablet:mb-8 desktop:mb-10 px-4 tablet:px-6 pt-4 tablet:pt-6 laptop:pt-8 pb-32 tablet:pb-12 laptop:pb-0 bg-brand-background">
            <PageBreadcrumbs :items="breadcrumbs" class="mb-4 laptop:mb-6" />
            <!-- The content column and a 340px sidebar from laptop up. The columns stretch to the same height, so the
                 sidebar can stick within its own. -->
            <div class="grid grid-cols-1 laptop:grid-cols-[minmax(0,1fr)_340px] gap-12">
                <!-- Left Column - Main Content -->
                <div class="space-y-12">

                    <!-- The description, its cards and the gallery, 32px apart -->
                    <section aria-labelledby="trip-about-heading" class="space-y-8">
                        <!-- First description section, straight on the page as the intro -->
                        <div>
                            <p id="trip-about-heading" class="text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent mb-3">
                                {{ t('trip_show.about_trip') }}
                            </p>
                            <template v-if="leadSection">
                                <h2 v-if="leadSection.title" class="text-base laptop:text-2xl desktop:text-3xl leading-tight font-semibold text-brand-primary mb-4">
                                    {{ leadSection.title }}
                                </h2>
                                <!-- prose-brand sets its own size and line height on paragraphs, the prose-p modifiers override those -->
                                <div class="prose prose-brand max-w-none text-base leading-[1.8] prose-p:text-base prose-p:leading-[1.8]"
                                    v-html="leadSection.html"></div>
                            </template>
                        </div>

                        <!-- The other description sections as cards: three in a row from 1100px on, two from 640px on,
                             one below. Grid items stretch, so the cards in a row are equally high. -->
                        <div v-if="storySections.length" class="grid grid-cols-1 min-[640px]:grid-cols-2 min-[1100px]:grid-cols-3 gap-5">
                            <TripStorySection v-for="section in storySections" :key="section.key" :section="section"
                                :image="section.image" :image-alt="section.imageAlt" />
                        </div>

                        <!-- The journey there, over the full width of the content column below the cards -->
                        <TripJourneySection v-if="journeySection" :section="journeySection"
                            :variant="journeySection.variant" :image="journeySection.image"
                            :image-alt="journeySection.imageAlt" />

                        <div>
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
                        </div>

                        <!-- Who tells the story, with a question about the trip -->
                        <GuideByline :question-message="tripMessage" />
                    </section>

                    <!-- The section menu, sticky below the site header down the content column -->
                    <TripSectionNav />

                    <!-- The departures of a group trip: after the story, before the day-by-day itinerary -->
                    <TripDepartures v-if="isGroupTrip" v-reveal :departures="departures" :fees="departureFees" :trip-name="trip.name"
                        @request="requestDeparture" />

                    <!-- Itinerary -->
                    <TripItinerary id="dag-tot-dag" :class="sectionTargetClass" :items="itinerary" />

                    <!-- Highlights: what there is to discover, right after the day-by-day itinerary -->
                    <TripHighlights id="ontdekken" :class="sectionTargetClass" :highlights="highlights" :heading="highlightsTitle" />

                    <!-- Who the trip suits and who it suits less -->
                    <TripFitPoints id="voor-wie" :class="sectionTargetClass" :fits="fitPoints?.fits"
                        :does-not-fit="fitPoints?.doesNotFit" :closing-line="fitPoints?.closingLine" />

                    <!-- What is and is not included -->
                    <TripIncluded id="wat-zit-erbij" :class="sectionTargetClass" :included-items="includedItems"
                        :excluded-items="excludedItems" :optional-items="optionalItems" />

                    <!-- The trip's practical information: travel and stay -->
                    <section v-if="hasPracticalInfo" id="over-deze-reis" aria-labelledby="over-deze-reis-heading"
                        :class="sectionTargetClass">
                        <p id="over-deze-reis-heading" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
                            {{ t('trip_show.section_nav.about') }}
                        </p>
                        <div class="space-y-6">
                            <template v-for="(label, key) in practicalSections" :key="key">
                                <div v-if="trip.practical_info?.[key]">
                                    <h3 class="text-base tablet:text-lg font-semibold text-brand-primary">
                                        {{ label }}
                                    </h3>
                                    <div class="prose prose-brand max-w-none" v-html="trip.practical_info[key]"></div>
                                </div>
                            </template>
                        </div>
                    </section>

                    <!-- The travel information of the countries of the trip -->
                    <section v-if="hasCountryInfo" id="over-het-land" aria-labelledby="over-het-land-heading"
                        :class="sectionTargetClass">
                        <p id="over-het-land-heading" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
                            {{ t('trip_show.section_nav.country') }}
                        </p>
                        <div class="space-y-6">
                            <TripTravelInfo :destinations="trip.destinations" :travel-info-sections="travelInfoSections" />
                        </div>
                    </section>

                    <!-- Testimonials: right before the guide and the plan, as the last nudge before a request -->
                    <TripTestimonials :testimonials="testimonials" />

                    <!-- Plan this trip: who arranges it, then how a request goes and the request button -->
                    <div class="space-y-8">
                        <TripGuide v-reveal :trip-name="trip.name" />
                        <TripPlanSteps v-reveal :is-group-trip="isGroupTrip" @request="openRequest"
                            @choose-departure="jumpToDepartures" />
                    </div>

                    <!-- Frequently asked questions: after the plan, as reference once the request has been pointed out -->
                    <TripFaq id="veelgestelde-vragen" :class="sectionTargetClass" :faqs="faqs" />

                    <!-- Stories that go with this trip -->
                    <RelatedStories v-reveal :stories="stories" />
                </div>

                <!-- Right Column - Sidebar: a sticky card from laptop up, a panel at the bottom of the window below.
                     The page passes the blocks; a block without content is left out, heading and all. -->
                <div>
                    <TripSidebar>
                        <template #summary>
                            <TripKeyFacts :facts="sidebarFacts">
                                <!-- What kind of trip it is: the icon and the name on one line, the explanation below -->
                                <ul v-if="traits.length" class="mt-2 pb-3 space-y-3 border-b border-brand-secondary">
                                    <li v-for="trait in traits" :key="trait.value">
                                        <p class="flex items-center gap-2 text-base font-semibold text-brand-primary">
                                            <component :is="TRAIT_ICONS[trait.value]" v-if="TRAIT_ICONS[trait.value]"
                                                class="w-5 h-5 shrink-0" aria-hidden="true" />
                                            {{ trait.label }}
                                        </p>
                                        <p class="mt-1 text-sm leading-relaxed text-brand-light">{{ trait.description }}</p>
                                    </li>
                                </ul>
                            </TripKeyFacts>
                        </template>
                        <template #cta>
                            <Button v-if="isGroupTrip" href="#departure-dates" @click="jumpToDepartures" :class="ctaClass">
                                {{ t('trip_show.inquiry.cta_choose_departure') }}
                            </Button>
                            <Button v-else @click="openRequest" :class="ctaClass">
                                {{ t('trip_show.inquiry.cta_make_request') }}
                            </Button>
                        </template>
                    </TripSidebar>
                </div>
            </div>
        </div>

        <!-- Above the collapsed sidebar panel on phones and tablets -->
        <MessageButton raised :message="tripMessage" />
    </Layout>
    <Modal :open="requestModalOpen" @close="requestModalOpen = false">
        <TripRequestForm :trip="trip" :departures="departures" :departure="requestedDeparture"
            @submitted="requestModalOpen = false" />
    </Modal>
</template>
