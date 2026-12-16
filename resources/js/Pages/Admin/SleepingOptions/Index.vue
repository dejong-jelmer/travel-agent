<script setup>
import { useI18n } from 'vue-i18n';

defineProps({
    // Shape: [{ id, label, space, lockable, washing, bed, breakfast, note, trips_count }], by label
    options: Array,
});

const { t } = useI18n();
</script>

<template>
    <Admin>
        <div class="w-full flex flex-col tablet:flex-row justify-between mb-6">
            <div class="mb-4 tablet:mb-0">
                <h1 class="text-3xl font-bold">{{ t('admin.sleeping_options.index.title') }}</h1>
                <p class="mt-1 text-sm text-gray-700/50">{{ t('admin.sleeping_options.index.help') }}</p>
            </div>
            <IconLink v-tippy="t('admin.sleeping_options.actions.create')" icon="Plus" type="info"
                :href="route('admin.sleeping-options.create')" />
        </div>

        <ul v-if="options.length" class="space-y-4">
            <li v-for="option in options" :key="option.id"
                class="flex flex-col tablet:flex-row tablet:items-center gap-4 bg-white rounded-lg border border-gray-200 shadow-sm p-4">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-700">{{ option.label }}</p>
                    <p class="mt-1 text-sm text-gray-700/60">
                        {{ t('admin.sleeping_options.index.trips', { count: option.trips_count }) }}
                    </p>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0">
                    <IconLink icon="Pencil" :href="route('admin.sleeping-options.edit', option.id)"
                        v-tippy="t('admin.sleeping_options.actions.edit')" />
                    <IconLink type="delete" icon="Trash2" :href="route('admin.sleeping-options.destroy', option.id)"
                        method="delete" :showConfirm="true" :prompt="t('admin.sleeping_options.actions.delete_confirm')"
                        v-tippy="t('admin.sleeping_options.actions.delete')" />
                </div>
            </li>
        </ul>
        <p v-else class="p-5">{{ t('admin.sleeping_options.index.empty') }}</p>
    </Admin>
</template>
