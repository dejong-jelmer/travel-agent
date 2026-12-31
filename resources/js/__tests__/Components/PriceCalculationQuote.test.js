import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import Quote from "@/Pages/Admin/PriceCalculations/Quote.vue";

// The request the page sends: { url, data, options }
let sent;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { locale: "nl" } }),
    useForm: (data) => {
        const form = reactive({
            ...data,
            errors: {},
            isDirty: false,
            put: (url, options) => {
                sent = { url, options, data: Object.fromEntries(Object.keys(data).map((key) => [key, form[key]])) };
            },
        });
        return form;
    },
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const route = (name, params) => `/${name}/${params?.price_calculation ? `?price_calculation=${params.price_calculation}` : params}`;

beforeEach(() => {
    sent = null;
    vi.stubGlobal("route", route);
    vi.stubGlobal("location", { href: "" });
});
afterEach(() => vi.unstubAllGlobals());

const quote = {
    customer_name: null,
    trip_name: "Bordeaux",
    departure_date: "2027-05-12",
    return_date: "2027-05-17",
    inclusions: "Treinreis\nOntbijt",
    valid_until: "2027-01-13",
};

const field = (tag) => ({
    props: ["modelValue", "name"],
    emits: ["update:modelValue"],
    template: `<${tag} :name="name" :value="modelValue" @input="$emit('update:modelValue', $event.target.value)" />`,
});
const mountQuote = (props = {}) => mount(Quote, {
    props: { calculation: { id: 12, title: "Eerste klas", travelers: 2, price: 198050, price_per_person: 99025 }, quote, ...props },
    global: {
        mocks: { $t: (key) => key, route },
        stubs: { Admin: { template: "<div><slot /></div>" }, FormSubmit: true, Input: field("input"), TextArea: field("textarea") },
    },
});

describe("The quote of a calculation", () => {
    it("shows the price of the calculation and what the trip tells", () => {
        const wrapper = mountQuote();

        expect(wrapper.find('[data-testid="price"]').text().replace(/\s/g, " ")).toBe("€ 1.980,50");
        expect(Object.fromEntries(wrapper.findAll("[name]").map(({ element }) => [element.name, element.value])))
            .toEqual({ ...quote, customer_name: "" });
    });

    it("asks for no name when the request has it", () => {
        const wrapper = mountQuote({ tripRequest: { id: 31, name: "Anne de Vries" } });

        expect(wrapper.find('input[name="customer_name"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="linked-request"] a').attributes("href")).toBe("/admin.trip-requests.edit/31");
    });

    it("downloads the PDF after the quote is saved", async () => {
        const wrapper = mountQuote();
        await wrapper.find('input[name="customer_name"]').setValue("Anne de Vries");
        await wrapper.find("form").trigger("submit");

        expect(sent.url).toBe("/admin.price-calculations.quote.update/12");
        expect(sent.data).toEqual({ ...quote, customer_name: "Anne de Vries" });
        expect(window.location.href).toBe("");

        sent.options.onSuccess();
        expect(window.location.href).toBe("/admin.price-calculations.quote.pdf/12");
    });

    it("becomes a booking once it is saved", async () => {
        const makeBooking = (wrapper) => wrapper.find('[data-testid="make-booking"]');

        expect(makeBooking(mountQuote({ booking: null })).exists()).toBe(false);

        const wrapper = mountQuote({ booking: { id: null, refusal: null } });
        expect(makeBooking(wrapper).attributes("href")).toBe("/admin.bookings.create/?price_calculation=12");

        // The booking is made from what is saved
        wrapper.vm.form.isDirty = true;
        await nextTick();
        expect(makeBooking(wrapper).exists()).toBe(false);
        expect(wrapper.text()).toContain("form.footer.unsaved_changes");
    });

    it("tells why it cannot become a booking, with the booking there is already", () => {
        const wrapper = mountQuote({ booking: { id: 7, refusal: "Er is al een boeking." } });
        const refusal = wrapper.find('[data-testid="booking-refusal"]');

        expect(refusal.text()).toContain("Er is al een boeking.");
        expect(refusal.find("a").attributes("href")).toBe("/admin.bookings.show/7");
        expect(wrapper.find('[data-testid="make-booking"]').exists()).toBe(false);

        const withoutTrip = mountQuote({ booking: { id: null, refusal: "Deze offerte hoort niet bij een reis." } });
        expect(withoutTrip.find('[data-testid="booking-refusal"] a').exists()).toBe(false);
    });
});
