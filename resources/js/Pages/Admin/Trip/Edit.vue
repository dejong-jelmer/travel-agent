<script setup>
import { useForm } from "@inertiajs/vue3";

const props = defineProps({
    trip: Object,
    destinations: Object,
    typeOptions: Object,
    transportOptions: Object,
    priceLabelOptions: Object,
    keyFactIconOptions: Array,
    highlightCategoryOptions: Array,
    heroFocusOptions: Array,
    tripTypeOptions: Array,
    tripFormatOptions: Array,
    formatLocked: Boolean,
    journeySectionOptions: Array,
    practicalSections: Object,
    sleepingOptionOptions: Array,
    aboutDefaults: Object,
});

// Initialize practical_info with all keys from practicalSections, merging with existing data
const initializePracticalInfo = () => {
    const info = {};
    Object.keys(props.practicalSections).forEach(key => {
        info[key] = props.trip.practical_info?.[key] ?? '';
    });
    return info;
};

const fitPointsOf = (kind) => (props.trip.fit_points ?? [])
    .filter((point) => point.kind === kind)
    .map(({ text }) => ({ text }));

const timetableOf = (direction) => (props.trip.timetable_rows ?? [])
    .filter((row) => row.direction === direction)
    .map(({ station, time }) => ({ station, time }));

const form = useForm({
    ...props.trip,
    destinations: props.trip.destinations?.map(destination => destination.id) ?? [],
    journey_section: props.trip.journey_section ?? "",
    // Spread into an object: PHP sends a trip without section photos as an empty array
    section_images: { ...props.trip.section_images },
    heroImage: props.trip.hero_image?.public_url ?? null,
    hero_image_alt: props.trip.hero_image?.alt ?? '',
    images: props.trip.image_paths ?? [],
    items: props.trip.items ?? [],
    faqs: props.trip.faqs?.map(({ id, question, answer }) => ({ id, question, answer })) ?? [],
    // The points of the "past deze reis bij je" block per kind, in their order
    fit_points: {
        fits: fitPointsOf('fits'),
        does_not_fit: fitPointsOf('does_not_fit'),
    },
    prices: props.trip.prices?.map(p => ({
        id: p.id,
        base_price_pp: p.base_price_pp / 100,
        single_supplement: p.single_supplement / 100,
        valid_from: p.valid_from,
        valid_until: p.valid_until,
        label: p.label,
    })) ?? [],
    practical_info: initializePracticalInfo(),
    about_title: props.trip.about_title ?? "",
    tips: props.trip.tips?.map(({ title, text }) => ({ title, text })) ?? [],
    // The rows of the timetable per direction, in their order
    timetable: {
        outbound: timetableOf('outbound'),
        return: timetableOf('return'),
    },
    timetable_disclaimer: props.trip.timetable_disclaimer ?? "",
    // The ids of the sleeping options the trip offers, in their order
    sleeping_options: props.trip.sleeping_options?.map(({ id }) => id) ?? [],
    route_exceptions: props.trip.route_exceptions ?? "",
    blocked_dates: JSON.parse(JSON.stringify(props.trip.blocked_dates ?? { dates: [], weekdays: [] })),
});

function submit() {
    form.post(route("admin.trips.update", props.trip), { forceFormData: true });
}

</script>

<template>
    <Admin>
        <TripForm
            :form="form"
            :destinations="destinations"
            :type-options="typeOptions"
            :transport-options="transportOptions"
            :price-label-options="priceLabelOptions"
            :key-fact-icon-options="keyFactIconOptions"
            :highlight-category-options="highlightCategoryOptions"
            :hero-focus-options="heroFocusOptions"
            :trip-type-options="tripTypeOptions"
            :trip-format-options="tripFormatOptions"
            :format-locked="formatLocked"
            :journey-section-options="journeySectionOptions"
            :gallery-images="trip.images"
            :practical-sections="practicalSections"
            :sleeping-option-options="sleepingOptionOptions"
            :about-defaults="aboutDefaults"
            @submit="submit" />
    </Admin>
</template>
