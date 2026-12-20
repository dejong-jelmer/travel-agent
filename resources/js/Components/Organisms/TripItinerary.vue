<script setup>
import { computed } from 'vue';
import { BedDouble, Info, MoonStar, Plus, TrainFront } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import NightTrainIcon from '@/Icons/NightTrainIcon.vue';

const props = defineProps({
    // Shape: [{ id, type, day_from, day_to, day_count, title, description, accommodation_label, remark, image }], see
    // ItineraryService::forDisplay: an optional item has no day numbers. A trip without itinerary passes an empty list
    // and the section is not shown.
    items: { type: Array, default: () => [] },
});

const { t } = useI18n();

// From desktop on the days run in two columns that read downwards: the first half of the trip on the left, the rest
// on the right. An odd count puts the extra day on the left.
const rows = computed(() => Math.ceil(props.items.length / 2));

const isTravelDay = (item) => ['train', 'night_train'].includes(item.type);

// A day the traveler can add to the trip, not part of it by default
const isOptional = (item) => item.type === 'optional';

const isLast = (index) => index === props.items.length - 1;

// The last day of the left column, which ends its column from desktop on
const endsLeftColumn = (index) => index === rows.value - 1;

// The day or range of days, e.g. "3" or "3-6"
const days = (item) => item.day_to ? `${item.day_from}-${item.day_to}` : `${item.day_from}`;

const label = (item) => {
    if (isTravelDay(item)) {
        return `${t('trip_itinerary.day')} ${days(item)} · ${t('trip_itinerary.travel_day')}`;
    }
    if (isOptional(item)) {
        return t('trip_itinerary.optional_days', { count: item.day_count }, item.day_count);
    }

    return `${t('trip_itinerary.day')} ${days(item)}`;
};

// The marker of an optional day is open with a dashed border, like the line between the days, even as the last day,
// with a plus instead of a day number; otherwise the last day is amber and the others teal
const markerClass = (item, index) => {
    if (isOptional(item)) {
        return 'border-2 border-dashed border-brand-primary text-brand-primary';
    }

    return isLast(index) ? 'bg-brand-accent text-brand-text' : 'bg-brand-primary text-white';
};
</script>

<template>
    <!-- No visible heading: the eyebrow names the section, and the aria-label names it for screen readers -->
    <section v-if="items?.length" :aria-label="$t('trip_show.itinerary_heading')"
        class="px-5 py-10 tablet:px-10 tablet:py-16 rounded-2xl bg-brand-secondary">
        <p class="mb-6 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ $t('trip_show.itinerary_heading') }}
        </p>

        <!-- One sequence below desktop. From desktop on a grid that fills column by column, with as many rows as
             the left column has days; display: block ignores the rows below desktop. Each day comes into view on
             its own, a day of the right column a little after the day beside it. -->
        <ol class="list-none desktop:grid desktop:grid-cols-2 desktop:grid-flow-col desktop:gap-x-12 desktop:gap-y-0"
            :style="{ gridTemplateRows: `repeat(${rows}, auto)` }">
            <li v-for="(item, index) in items" :key="item.id" v-reveal="{ delay: index >= rows ? 80 : 0 }"
                class="flex items-start gap-5">
                <!-- Rail: the marker with a dashed line below it down to the next day. The rail stretches to the
                     height of the day, which in the grid is the height of its row. -->
                <div class="flex flex-col items-center self-stretch w-[34px] shrink-0">
                    <!-- Round, or a pill for a range of days; a pill wider than the rail overflows it on both sides -->
                    <span
                        class="flex items-center justify-center h-[34px] min-w-[34px] px-2 rounded-full whitespace-nowrap font-display text-[15px] font-bold"
                        :class="markerClass(item, index)">
                        <MoonStar v-if="item.type === 'night_train'" class="w-4 h-4 tablet:w-[18px] tablet:h-[18px]" aria-hidden="true" />
                        <TrainFront v-else-if="item.type === 'train'" class="w-4 h-4 tablet:w-[18px] tablet:h-[18px]" aria-hidden="true" />
                        <Plus v-else-if="isOptional(item)" class="w-4 h-4 tablet:w-[18px] tablet:h-[18px]" aria-hidden="true" />
                        <template v-else>{{ days(item) }}</template>
                    </span>
                    <!-- None under the last day, and from desktop on none under the last day of the left column -->
                    <span v-if="!isLast(index)" aria-hidden="true"
                        class="flex-1 w-0 border-l-2 border-dashed border-brand-earth"
                        :class="{ 'desktop:hidden': endsLeftColumn(index) }"></span>
                </div>

                <!-- The space below the text sits inside the day, so the dashed line runs on to the next marker -->
                <div class="flex-1 min-w-0 pb-[26px]">
                    <p class="text-[12.5px] uppercase tracking-[0.14em] text-brand-primary/85">
                        {{ label(item) }}
                    </p>
                    <h3 class="mt-1 text-[20px] leading-snug font-semibold text-brand-primary">
                        {{ item.title }}
                    </h3>

                    <p v-if="item.accommodation_label"
                        class="flex items-start gap-2 mt-1.5 text-[14px] tablet:text-[14.5px] leading-[1.5] text-brand-primary/85">
                        <!-- On a night train the night is spent on board, see ItineraryService::forDisplay -->
                        <NightTrainIcon v-if="item.type === 'night_train'" class="w-4 h-4 mt-[3px] flex-shrink-0" />
                        <BedDouble v-else class="w-4 h-4 mt-[3px] flex-shrink-0" aria-hidden="true" />
                        <span>{{ item.accommodation_label }}</span>
                    </p>

                    <p class="mt-1.5 text-[15px] leading-[1.7] text-brand-text">
                        {{ item.description }}
                    </p>
                    <p v-if="item.remark"
                        class="flex items-start gap-2 mt-[14px] text-[14px] tablet:text-[14.5px] leading-[1.5] text-brand-primary/85">
                        <Info class="w-4 h-4 mt-[3px] flex-shrink-0" aria-hidden="true" />
                        <span>{{ item.remark }}</span>
                    </p>
                </div>
            </li>
        </ol>
    </section>
</template>
