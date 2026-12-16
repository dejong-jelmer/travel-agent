<script setup>
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

// "Slapen in de nachttrein": the sleeping options the trip offers compared row by row, with the practical notes as
// plain lines below. From 640px on a table with a column per option; below that a card per option, so the comparison
// never scrolls sideways.
defineProps({
    // Shape: [{ id, label, space, lockable, washing, bed, breakfast }], in the trip's order
    options: {
        type: Array,
        required: true,
    },
    // The notes of these options and the trip's route exceptions, each a plain line
    notes: {
        type: Array,
        default: () => [],
    },
})

// The rows of the comparison, as SleepingOption::COMPARISON_FIELDS
const FIELDS = ['space', 'lockable', 'washing', 'bed', 'breakfast']
</script>

<template>
    <div>
        <h3 class="mb-4 text-lg laptop:text-xl leading-snug font-semibold text-brand-primary">
            {{ t('trip_show.about.sleeping.heading') }}
        </h3>

        <div class="hidden min-[640px]:block overflow-hidden rounded-[18px] bg-white shadow-[0_6px_22px_rgba(30,45,61,0.08)]">
            <table class="w-full table-fixed text-left text-[14px] leading-normal">
                <caption class="sr-only">{{ t('trip_show.about.sleeping.caption') }}</caption>
                <colgroup>
                    <col class="w-[118px]" />
                    <col v-for="option in options" :key="option.id" />
                </colgroup>
                <thead class="bg-brand-primary/10">
                    <tr>
                        <td class="px-4 py-3"></td>
                        <th v-for="option in options" :key="option.id" scope="col"
                            class="px-4 py-3 font-semibold text-brand-primary">{{ option.label }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="field in FIELDS" :key="field" class="border-t border-brand-primary/10">
                        <th scope="row" class="px-4 py-3 align-top font-medium text-brand-light">
                            {{ t(`trip_show.about.sleeping.rows.${field}`) }}
                        </th>
                        <td v-for="option in options" :key="option.id" class="px-4 py-3 align-top text-brand-text">
                            {{ option[field] }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ul role="list" class="min-[640px]:hidden space-y-4">
            <li v-for="option in options" :key="option.id"
                class="overflow-hidden rounded-[18px] bg-white shadow-[0_6px_22px_rgba(30,45,61,0.08)] text-[14px] leading-normal">
                <h4 class="bg-brand-primary/10 px-4 py-3 text-[14px] font-semibold text-brand-primary">{{ option.label }}</h4>
                <dl>
                    <div v-for="field in FIELDS" :key="field"
                        class="grid grid-cols-[118px_minmax(0,1fr)] gap-x-4 px-4 py-3 border-t border-brand-primary/10 first:border-t-0">
                        <dt class="font-medium text-brand-light">{{ t(`trip_show.about.sleeping.rows.${field}`) }}</dt>
                        <dd class="text-brand-text">{{ option[field] }}</dd>
                    </div>
                </dl>
            </li>
        </ul>

        <div v-if="notes.length" class="mt-5 space-y-2">
            <p v-for="(note, index) in notes" :key="index" class="text-[15px] leading-relaxed text-brand-text">{{ note }}</p>
        </div>
    </div>
</template>
