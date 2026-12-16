<script setup>
import { useI18n } from 'vue-i18n';

// A way to sleep in a night train, shared by the trips that offer it: its label, a value for every row of the
// comparison on the trip page and an optional note below it
defineProps({
    form: Object,
    // Shape: { label, value, note }, the maximum lengths of these fields (see SleepingOption)
    limits: Object,
});

const emit = defineEmits(['submit']);
const { t } = useI18n();

// Keep in sync with SleepingOption::COMPARISON_FIELDS
const FIELDS = ['space', 'lockable', 'washing', 'bed', 'breakfast'];
</script>

<template>
    <form @submit.prevent="emit('submit')" class="max-w-wide mx-auto">
        <div class="bg-white py-10">
            <h1 class="text-3xl font-bold text-gray-700">
                {{ form.id ? t('forms.sleeping_option.edit_heading') : t('forms.sleeping_option.new_heading') }}
            </h1>
            <p class="mt-1 text-sm text-gray-700/50">{{ t('forms.sleeping_option.subheading') }}</p>
        </div>

        <section class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-6 space-y-6">
                <Input type="text" name="label" :label="t('forms.sleeping_option.fields.label')" :required="true"
                    :maxlength="limits.label" v-model="form.label" :feedback="form.errors.label" />

                <div class="grid gap-6 tablet:grid-cols-2">
                    <Input v-for="field in FIELDS" :key="field" type="text" :name="field"
                        :label="t(`trip_show.about.sleeping.rows.${field}`)" :required="true"
                        :maxlength="limits.value" v-model="form[field]" :feedback="form.errors[field]" />
                </div>

                <div>
                    <TextArea name="note" :label="t('forms.sleeping_option.fields.note')" :rows="3"
                        :maxlength="limits.note" v-model="form.note" :feedback="form.errors.note" />
                    <p class="mt-2 text-xs text-gray-700/30">{{ t('forms.sleeping_option.fields.note_help') }}</p>
                </div>
            </div>
        </section>

        <FormFooter :form="form"
            :label="form.id ? t('forms.sleeping_option.submit.update') : t('forms.sleeping_option.submit.create')"
            @submit="emit('submit')" />
    </form>
</template>
