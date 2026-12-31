import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import Edit from "@/Pages/Admin/Settings/Edit.vue";

// The settings the page sends, as JSON like Inertia does
let sent;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { locale: "nl" } }),
    useForm: (data) => {
        const form = reactive({
            ...data,
            errors: {},
            transform(callback) {
                form.transformer = callback;
                return form;
            },
            put: () => {
                sent = JSON.parse(JSON.stringify(form.transformer(
                    Object.fromEntries(Object.keys(data).map((key) => [key, form[key]])),
                )));
            },
        });
        return form;
    },
}));

beforeEach(() => {
    sent = null;
    vi.stubGlobal("route", (name) => `/${name}`);
    // The browser is two hours ahead of UTC, as in a Dutch summer, also where the tests run in UTC
    const toISOString = Date.prototype.toISOString;
    vi.spyOn(Date.prototype, "toISOString").mockImplementation(function () {
        return toISOString.call(new Date(this.getTime() - (this.getTimezoneOffset() + 120) * 60000));
    });
});
afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

const DatePicker = { name: "DatePicker", props: ["modelValue"], emits: ["update:modelValue"], template: "<div />" };
const mountPage = () => mount(Edit, {
    props: { settings: { booking_season_end: "2027-06-17" } },
    global: {
        stubs: { Admin: { template: "<div><slot /></div>" }, DatePicker, Input: true, FormFooter: true },
    },
});

describe("The end of the booking season on the settings page", () => {
    it("stays the same when the settings are saved without a change", async () => {
        const wrapper = mountPage();

        await wrapper.find("form").trigger("submit");

        expect(sent.booking_season_end).toBe("2027-06-17");
    });

    it.each([
        ["the day that is picked, also just after midnight", new Date(2027, 5, 18, 0, 30), "2027-06-18"],
        ["empty when the date is cleared", null, null],
    ])("is %s", async (_, picked, expected) => {
        const wrapper = mountPage();

        wrapper.findComponent({ name: "DatePicker" }).vm.$emit("update:modelValue", picked);
        await wrapper.find("form").trigger("submit");

        expect(sent.booking_season_end).toBe(expected);
    });
});
