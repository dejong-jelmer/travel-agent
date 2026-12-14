<script setup>
import { ref, computed } from 'vue'
import { Route, Users } from '@lucide/vue';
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

// The country names in the heading of the country block: those of the destinations that have travel info, once each
// (two regions of one country share its name), joined as in destinations_formatted
const countryNames = computed(() => {
    const names = [...new Set((props.trip.destinations ?? [])
        .filter(destination => Object.keys(props.travelInfoSections ?? {}).some(key => destination.travel_info?.[key]))
        .map(destination => destination.name))]

    return names.length > 1 ? `${names.slice(0, -1).join(', ')} & ${names.at(-1)}` : (names[0] ?? '')
})

const hasCountryInfo = computed(() => countryNames.value !== '')

const hasPracticalInfo = computed(() =>
    Object.keys(props.practicalSections ?? {}).some(key => props.trip.practical_info?.[key])
)

const hasTripItems = computed(() => Object.keys(props.tripItems ?? {}).length > 0)

// The top of the sidebar: the price, then the region, country and duration on one line
const priceLabel = computed(() => {
    if (!props.trip.is_expected) {
        return t('trip_show.inquiry.price_from', { price: props.trip.price_formatted })
    }

    return isGroupTrip.value ? t('trip_show.inquiry.expected_group') : t('trip_show.inquiry.expected')
})
const tripDetails = computed(() =>
    [props.trip.destinations_formatted, t('trip_show.inquiry.duration_label', { duration: props.trip.duration })]
        .filter(Boolean)
        .join(' · ')
)

// The request button in the sidebar, as wide as the card
const ctaClass = 'w-full flex justify-center items-center'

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

                <!-- Right Column - Sidebar: a sticky card from laptop up, a panel at the bottom of the window below.
                     The page passes the blocks; a block without content is left out, heading and all. -->
                <div class="laptop:col-span-1">
                    <TripSidebar :price="priceLabel" :details="tripDetails">
                        <template #cta>
                            <Button v-if="isGroupTrip" href="#departure-dates" @click="jumpToDepartures" :class="ctaClass">
                                {{ t('trip_show.inquiry.cta_choose_departure') }}
                            </Button>
                            <Button v-else @click="openRequest" :class="ctaClass">
                                {{ t('trip_show.inquiry.cta_make_request') }}
                            </Button>
                        </template>

                        <!-- What kind of trip it is, with a short explanation -->
                        <AccordionSection v-if="traits.length" :title="t('trip_show.sidebar_sections.about')" default-open>
                            <ul class="space-y-4">
                                <li v-for="trait in traits" :key="trait.value" class="flex items-start gap-3">
                                    <component :is="TRAIT_ICONS[trait.value]" v-if="TRAIT_ICONS[trait.value]"
                                        class="w-5 h-5 mt-0.5 shrink-0 text-brand-primary" aria-hidden="true" />
                                    <div class="min-w-0">
                                        <p class="text-base font-semibold text-brand-primary">{{ trait.label }}</p>
                                        <p class="text-sm leading-relaxed text-brand-light">{{ trait.description }}</p>
                                    </div>
                                </li>
                            </ul>
                        </AccordionSection>

                        <AccordionSection v-if="hasPracticalInfo" :title="t('trip_show.sidebar_sections.travel_and_stay')">
                            <div class="space-y-4">
                                <template v-for="(label, key) in practicalSections" :key="key">
                                    <div v-if="trip.practical_info?.[key]">
                                        <h3 class="text-base tablet:text-lg font-semibold text-brand-primary">
                                            {{ label }}
                                        </h3>
                                        <div class="prose prose-brand max-w-none" v-html="trip.practical_info[key]"></div>
                                    </div>
                                </template>
                            </div>
                        </AccordionSection>

                        <AccordionSection v-if="hasTripItems" :title="t('trip_show.sidebar_sections.included')">
                            <TripItems :trip-items="tripItems" />
                        </AccordionSection>

                        <AccordionSection v-if="hasCountryInfo"
                            :title="t('trip_show.sidebar_sections.country', { country: countryNames })">
                            <TripTravelInfo :destinations="trip.destinations" :travel-info-sections="travelInfoSections" />
                        </AccordionSection>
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
