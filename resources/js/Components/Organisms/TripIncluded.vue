<script setup>
import { computed } from 'vue';
import TripItemList from '@/Components/Molecules/TripItemList.vue';

// What the trip includes, what it does not and what can be added, as lists of texts from TripItemService::forDisplay().
// An empty list shows no card; without any items the section is left out.
const props = defineProps({
    includedItems: { type: Array, default: () => [] },
    excludedItems: { type: Array, default: () => [] },
    optionalItems: { type: Array, default: () => [] },
});

const hasItems = computed(() => props.includedItems.length + props.excludedItems.length + props.optionalItems.length > 0);
</script>

<template>
    <section v-if="hasItems" aria-labelledby="trip-included-heading">
        <p id="trip-included-heading" class="mb-4 text-[13px] font-semibold uppercase tracking-[0.14em] text-brand-accent">
            {{ $t('trip_show.trip_items_heading') }}
        </p>

        <!-- Included and excluded side by side while the column holds two cards of 280px, stacked below; the row
             stretches them to the same height. The optional items below, the width of the column. Each card comes
             into view on its own, excluded a little after included. The v-ifs repeat TripItemList's own: without
             items it renders no element, and v-reveal needs one. -->
        <div class="space-y-5">
            <div v-if="includedItems.length || excludedItems.length" class="flex flex-wrap gap-5">
                <TripItemList v-if="includedItems.length" v-reveal variant="included"
                    :heading="$t('trip_show.items.included')" :items="includedItems" class="flex-[1_1_280px]" />
                <TripItemList v-if="excludedItems.length" v-reveal="{ delay: 80 }" variant="excluded"
                    :heading="$t('trip_show.items.excluded')" :items="excludedItems" class="flex-[1_1_280px]" />
            </div>
            <TripItemList v-if="optionalItems.length" v-reveal variant="optional"
                :heading="$t('trip_show.items.optional')" :items="optionalItems" />
        </div>
    </section>
</template>
