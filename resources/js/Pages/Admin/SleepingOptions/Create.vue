<script setup>
import { useForm } from "@inertiajs/vue3";

defineProps({
    limits: Object,
});

const form = useForm({
    label: '',
    space: '',
    lockable: '',
    washing: '',
    bed: '',
    breakfast: '',
    note: '',
});

function submit() {
    form.post(route("admin.sleeping-options.store"));
}
</script>

<template>
    <Admin>
        <div class="bg-white rounded-lg shadow p-4 tablet:p-6 laptop:p-10 desktop:p-12">
            <SleepingOptionForm :form="form" :limits="limits" @submit="submit" />
        </div>
    </Admin>
</template>
