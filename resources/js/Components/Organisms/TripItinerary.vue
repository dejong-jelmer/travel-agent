<script setup>
import { computed, ref, useId } from 'vue';
import { BedDouble, ChevronDown, Info, MoonStar, TrainFront } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import NightTrainIcon from '@/Icons/NightTrainIcon.vue';

const props = defineProps({
    // Shape: [{ id, type, day_from, day_to, title, description, accommodation_label, remark, image }], see
    // ItineraryService::forDisplay. A trip without itinerary passes an empty list and the section is not shown.
    items: { type: Array, default: () => [] },
});

const { t } = useI18n();

// Every day starts collapsed to its header (label, title, accommodation). The text and photo of a collapsed day stay
// in the page, only hidden with v-show, so search engines still read them. Several days can be open at once.
const openIds = ref(new Set());
const bodyIdPrefix = useId();

const bodyId = (item) => `${bodyIdPrefix}-${item.id}`;
const labelId = (item) => `${bodyIdPrefix}-${item.id}-label`;
const isOpen = (item) => openIds.value.has(item.id);

const toggle = (item) => {
    if (isOpen(item)) {
        openIds.value.delete(item.id);
    } else {
        openIds.value.add(item.id);
    }
};

const allOpen = computed(() => props.items.length > 0 && props.items.every(isOpen));

const toggleAll = () => {
    openIds.value = allOpen.value ? new Set() : new Set(props.items.map((item) => item.id));
};

const isTravelDay = (item) => item.type !== 'stay';

// The day or range of days, e.g. "3" or "3-6"
const days = (item) => item.day_to ? `${item.day_from}-${item.day_to}` : `${item.day_from}`;

const label = (item) => isTravelDay(item)
    ? `${t('trip_itinerary.day')} ${days(item)} · ${t('trip_itinerary.travel_day')}`
    : `${t('trip_itinerary.day')} ${days(item)}`;

// Rendered photo width per breakpoint (screens.js). The photo sits next to the text at 220px once the content column
// is at least 520px wide (the container query in the template), otherwise above it at the full column width. That
// column is the viewport minus the page padding (px-4, tablet:px-6), from laptop on the two-thirds column
// (grid-cols-3, gap-12, max-w-screen-desktop), the card border and padding (px-5, tablet:px-10) and the rail with its
// gap (32px, tablet:44px, plus 20px). It reaches 520px at a 714px viewport, drops below it when the sidebar appears at
// 900px and reaches it again at 1071px. Update this when that layout changes.
const imageSizes = '(min-width: 1071px) 220px, (min-width: 900px) calc(66.7vw - 194px), (min-width: 714px) 220px, (min-width: 600px) calc(100vw - 194px), calc(100vw - 126px)';
</script>

<template>
    <BaseCard v-if="items?.length" aria-labelledby="trip-itinerary-heading">
        <SectionHeader id="trip-itinerary-heading">{{ $t('trip_show.itinerary_heading') }}</SectionHeader>

        <div class="flex justify-end -mt-2 mb-4">
            <button type="button" data-testid="itinerary-toggle-all" @click="toggleAll"
                class="text-sm font-semibold text-brand-primary underline-offset-4 hover:underline rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                {{ allOpen ? $t('trip_itinerary.collapse_all') : $t('trip_itinerary.expand_all') }}
            </button>
        </div>

        <ol>
            <li v-for="(item, index) in items" :key="item.id"
                class="grid grid-cols-[32px_minmax(0,1fr)] tablet:grid-cols-[44px_minmax(0,1fr)] gap-x-5">
                <!-- Rail: the marker with a line below it down to the next item. Hidden from screen readers, as the
                     label next to it names the day as well. -->
                <div class="flex flex-col items-center" aria-hidden="true">
                    <!-- Round, or a pill for a range of days; a pill wider than the rail overflows it on both sides -->
                    <span
                        class="flex items-center justify-center h-8 min-w-8 tablet:h-9 tablet:min-w-9 px-2 rounded-full whitespace-nowrap"
                        :class="isTravelDay(item)
                            ? 'bg-brand-text text-brand-secondary'
                            : 'bg-white border-2 border-brand-primary text-sm font-semibold text-brand-primary'">
                        <MoonStar v-if="item.type === 'night_train'" class="w-4 h-4 tablet:w-[18px] tablet:h-[18px]" />
                        <TrainFront v-else-if="item.type === 'train'" class="w-4 h-4 tablet:w-[18px] tablet:h-[18px]" />
                        <template v-else>{{ days(item) }}</template>
                    </span>
                    <span v-if="index < items.length - 1" class="w-0.5 flex-1 bg-brand-accent/20"></span>
                </div>

                <!-- The space below an item sits inside it, so the rail line runs on to the next marker -->
                <div class="min-w-0 [container-type:inline-size]"
                    :class="{ 'pb-8 tablet:pb-9': index < items.length - 1 }">
                    <!-- The heading holds only the day's title; the day label stands before it. The button stretches
                         over the whole header (after:inset-0), so the label and the chevron open the day as well,
                         and draws its focus outline around all of it. The label describes the button, so it is read
                         with the button when tabbing through the days; aria-label or aria-labelledby would put it in
                         the heading's name again. -->
                    <div class="relative flex items-start gap-3">
                        <div class="flex-1 min-w-0">
                            <p :id="labelId(item)" class="text-[12.5px] uppercase tracking-[0.14em] text-brand-primary/85">
                                {{ label(item) }}
                            </p>
                            <h3 class="mt-1 text-[21px] leading-snug font-semibold text-brand-primary">
                                <button type="button" :aria-expanded="isOpen(item)" :aria-controls="bodyId(item)"
                                    :aria-describedby="labelId(item)" @click="toggle(item)"
                                    class="text-left focus-visible:outline-none after:absolute after:inset-0 after:rounded-sm focus-visible:after:outline focus-visible:after:outline-2 focus-visible:after:outline-offset-4 focus-visible:after:outline-brand-primary">
                                    {{ item.title }}
                                </button>
                            </h3>
                        </div>
                        <ChevronDown aria-hidden="true"
                            class="w-5 h-5 mt-7 flex-shrink-0 text-brand-primary transition-transform duration-[250ms] motion-reduce:transition-none"
                            :class="{ 'rotate-180': isOpen(item) }" />
                    </div>

                    <!-- Outside the button: the accommodation is not part of the day's title, and a paragraph
                         cannot sit inside a button. Padding keeps it aligned with the title above. -->
                    <p v-if="item.accommodation_label"
                        class="flex items-start gap-2 mt-1.5 text-[14px] tablet:text-[14.5px] leading-[1.5] text-brand-primary/85">
                        <!-- On a night train the night is spent on board, see ItineraryService::forDisplay -->
                        <NightTrainIcon v-if="item.type === 'night_train'" class="w-4 h-4 mt-[3px] flex-shrink-0" />
                        <BedDouble v-else class="w-4 h-4 mt-[3px] flex-shrink-0" aria-hidden="true" />
                        <span>{{ item.accommodation_label }}</span>
                    </p>

                    <!-- Photo above the text, or to the right of it once the column has room for both. Fades in when
                         the day opens; collapsing is instant. -->
                    <Transition
                        enter-active-class="transition-opacity duration-[250ms] ease-out motion-reduce:transition-none"
                        enter-from-class="opacity-0">
                        <div v-show="isOpen(item)" :id="bodyId(item)"
                            class="flex flex-col gap-4 mt-4 [@container(min-width:520px)]:flex-row [@container(min-width:520px)]:items-start [@container(min-width:520px)]:gap-6">
                            <ResponsiveImage v-if="item.image" :image="item.image" :sizes="imageSizes"
                                :alt="item.image.alt || item.title" loading="lazy"
                                class="w-full aspect-[16/10] flex-shrink-0 object-cover rounded-xl [@container(min-width:520px)]:order-last [@container(min-width:520px)]:w-[220px] [@container(min-width:520px)]:aspect-[4/3]" />
                            <div class="flex-1 min-w-0">
                                <p class="text-[16.5px] leading-[1.75] text-brand-text">
                                    {{ item.description }}
                                </p>
                                <p v-if="item.remark"
                                    class="flex items-start gap-2 mt-[14px] text-[14px] tablet:text-[14.5px] leading-[1.5] text-brand-primary/85">
                                    <Info class="w-4 h-4 mt-[3px] flex-shrink-0" aria-hidden="true" />
                                    <span>{{ item.remark }}</span>
                                </p>
                            </div>
                        </div>
                    </Transition>
                </div>
            </li>
        </ol>
    </BaseCard>
</template>
