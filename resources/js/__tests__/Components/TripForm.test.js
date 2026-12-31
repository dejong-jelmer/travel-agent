import { describe, it, expect, vi } from "vitest";
import { shallowMount } from "@vue/test-utils";
import { reactive } from "vue";
import TripForm from "@/Components/Organisms/Forms/TripForm.vue";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: {} }) }));

const mountForm = (form) => shallowMount(TripForm, {
    props: { form },
    global: {
        // The other fields are components of the app, which this test leaves out
        config: { warnHandler: () => {} },
        stubs: { DatePicker: { name: "DatePicker", props: ["modelValue"], emits: ["update:modelValue"], template: "<div />" } },
    },
});

describe("The publication date in the trip form", () => {
    it.each([
        // The calendar keeps the time of the old date, one hour after midnight in winter
        ["the day that is picked, also in summer time", new Date(2027, 3, 10, 1, 0), "2027-04-10"],
        ["empty when the date is cleared", null, null],
    ])("is %s", (_, picked, expected) => {
        const form = reactive({ published_at: "2026-12-30T00:00:00.000000Z", errors: {} });
        const wrapper = mountForm(form);

        wrapper.findComponent({ name: "DatePicker" }).vm.$emit("update:modelValue", picked);

        expect(form.published_at).toBe(expected);
    });
});
