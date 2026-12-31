import { describe, it, expect, vi, beforeAll, beforeEach } from "vitest";
import { mount } from "@vue/test-utils";
import { reactive } from "vue";

// What the page sends, as JSON like Inertia does
let sent;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { locale: "nl" } }),
    useForm: (data) => {
        const form = reactive({
            ...data,
            errors: {},
            clearErrors: vi.fn(),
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
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

let Edit;

beforeAll(async () => {
    vi.resetModules();
    Edit = (await import("@/Pages/Admin/Booking/Edit.vue")).default;
});

beforeEach(() => {
    sent = null;
    vi.stubGlobal("route", (name) => `/${name}`);
});

// A booking that is back the day before summer time starts
const mountEdit = () => mount(Edit, {
    props: {
        db_booking: {
            id: 2,
            trip: { id: 1, name: "Verona", format: "individual" },
            departure_date: "2027-03-20T00:00:00.000000Z",
            return_date: "2027-03-27T00:00:00.000000Z",
        },
    },
    global: {
        mocks: { route: (name) => `/${name}` },
        directives: { tippy: () => {} },
        stubs: {
            Admin: { template: "<div><slot /></div>" },
            DatePicker: { name: "DatePicker", props: ["modelValue"], emits: ["update:modelValue"], template: "<div />" },
            FormFooter: { emits: ["submit"], template: '<button @click="$emit(\'submit\')" />' },
            IconLink: true, Label: true, TextArea: true, Contact: true, Traveler: true, Price: true, Select: true,
        },
    },
});

describe("The return date of a booking that is edited", () => {
    it("stays the same when it is not changed", async () => {
        const wrapper = mountEdit();

        await wrapper.find("button").trigger("click");

        expect(sent.return_date).toBe("2027-03-27");
    });

    it.each([
        // The calendar keeps the time of the old date, one hour after midnight in winter
        ["the day that is picked, also in summer time", new Date(2027, 2, 30, 1, 0), "2027-03-30"],
        ["empty when the date is cleared", null, null],
    ])("is %s", async (_, picked, expected) => {
        const wrapper = mountEdit();

        wrapper.findComponent({ name: "DatePicker" }).vm.$emit("update:modelValue", picked);
        await wrapper.find("button").trigger("click");

        expect(sent.return_date).toBe(expected);
    });
});
