<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

// The timetable of the "over deze reis" section: a card for the departures on the way out and one for the arrivals on
// the way back, side by side while there is room, with the disclaimer below
const props = defineProps({
    // Shape: [{ station, time }], the Dutch stations with their departure time, in their order
    outbound: {
        type: Array,
        default: () => [],
    },
    // Shape: [{ station, time }], the Dutch stations with their arrival time, in their order
    return: {
        type: Array,
        default: () => [],
    },
    disclaimer: {
        type: String,
        required: true,
    },
})

// A direction without rows gets no card
const cards = computed(() => [
    { key: 'outbound', rows: props.outbound },
    { key: 'return', rows: props.return },
].filter(card => card.rows.length))
</script>

<template>
    <div>
        <div class="flex flex-wrap gap-5">
            <div v-for="card in cards" :key="card.key" class="flex-[1_1_260px] rounded-[18px] bg-brand-sand p-[22px]">
                <h4 class="mb-2 text-[17px] leading-snug font-semibold text-brand-primary">
                    {{ t(`trip_show.about.timetable.${card.key}`) }}
                </h4>
                <dl class="divide-y divide-brand-earth">
                    <div v-for="(row, index) in card.rows" :key="index" class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-base text-brand-text">{{ row.station }}</dt>
                        <dd class="text-base font-medium tabular-nums text-brand-primary">{{ row.time }}</dd>
                    </div>
                </dl>
            </div>
        </div>
        <p class="mt-3 text-[14px] leading-relaxed text-brand-light">{{ disclaimer }}</p>
    </div>
</template>
