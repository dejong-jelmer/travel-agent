<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { formatCents } from '@/Support/money.js';

defineProps({
    // Rows of { id, title, trip, request, travelers, price, updated_at }, with the price in cents
    calculations: Object,
    filters: Object,
    totalCalculations: Number,
});

const { t } = useI18n();

const locale = usePage().props.locale;
const fmt = (cents) => formatCents(cents, locale);

const columns = [
    { key: 'title', label: t('admin.price_calculator.index.table_headers.title'), sortable: true },
    { key: 'trip', label: t('admin.price_calculator.index.table_headers.trip'), sortable: true },
    { key: 'request', label: t('admin.price_calculator.index.table_headers.request'), sortable: false },
    { key: 'travelers', label: t('admin.price_calculator.index.table_headers.travelers'), sortable: false },
    { key: 'price', label: t('admin.price_calculator.index.table_headers.price'), sortable: false },
    { key: 'updated_at', label: t('admin.price_calculator.index.table_headers.updated_at'), sortable: true },
    { key: 'actions', label: t('admin.price_calculator.index.table_headers.actions'), sortable: false },
];
</script>

<template>
    <Admin>
        <DataTable v-if="totalCalculations > 0" :data="calculations.data" :columns="columns" :links="calculations.links"
            :current-sort="filters.sort" :current-direction="filters.direction" :current-search="filters.search" searchable
            :search-placeholder="t('admin.price_calculator.index.search_placeholder')"
            :empty-message="t('admin.price_calculator.index.no_calculations_found', { search: filters.search })">
            <template #cell-title="{ row }">
                <Link :href="route('admin.price-calculations.edit', row.id)" class="text-brand-link underline">
                    {{ row.title }}
                </Link>
            </template>

            <template #cell-price="{ row }">
                {{ fmt(row.price) }}
                <span class="block whitespace-nowrap text-xs text-gray-500">
                    {{ t('admin.price_calculator.index.per_person', { price: fmt(Math.round(row.price / row.travelers)) }) }}
                </span>
            </template>

            <template #cell-actions="{ row }">
                <DropdownMenu>
                    <template #default="{ MenuItem }">
                        <component :is="MenuItem">
                            <IconLink icon="Pencil" :href="route('admin.price-calculations.edit', row.id)"
                                v-tippy="t('admin.price_calculator.actions.edit')" />
                        </component>
                        <component :is="MenuItem">
                            <IconLink type="delete" icon="Trash2" :href="route('admin.price-calculations.destroy', row.id)"
                                method="delete" :showConfirm="true"
                                :prompt="t('admin.price_calculator.actions.delete_confirm')"
                                v-tippy="t('admin.price_calculator.actions.delete')" />
                        </component>
                    </template>
                </DropdownMenu>
            </template>
        </DataTable>

        <p v-else class="p-5">
            {{ t('admin.price_calculator.index.no_calculations') }}
            <Link :href="route('admin.price-calculator')" class="text-brand-link underline">
                {{ t('admin.price_calculator.index.first_calculation') }}
            </Link>
        </p>
    </Admin>
</template>
