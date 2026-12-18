<script setup>
import { useForm } from "@inertiajs/vue3";

const props = defineProps({
    option: Object,
    limits: Object,
});

const form = useForm({
    id: props.option.id,
    label: props.option.label,
    space: props.option.space,
    lockable: props.option.lockable,
    washing: props.option.washing,
    bed: props.option.bed,
    breakfast: props.option.breakfast,
    note: props.option.note ?? '',
});

function submit() {
    form.put(route("admin.sleeping-options.update", props.option.id));
}
</script>

<template>
    <Admin>
        <div class="bg-white rounded-lg shadow p-4 tablet:p-6 laptop:p-10 desktop:p-12">
            <SleepingOptionForm :form="form" :limits="limits" @submit="submit" />
        </div>
    </Admin>
</template>
