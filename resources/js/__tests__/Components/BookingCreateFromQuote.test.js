import { describe, it, expect, vi, beforeAll } from "vitest";
import { mount } from "@vue/test-utils";
import { reactive, nextTick } from "vue";
import { useDateFormatter } from "@/Composables/useDateFormatter";

// The margins of the settings, which a quote does not take
const page = { props: { locale: "nl", default_margin_basis_points: 1500, default_margin_amount: 25000, default_fee_per_person: 5000 } };

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    useForm: (data) => reactive({ ...data, errors: {}, clearErrors: vi.fn() }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { toDateString } = useDateFormatter();

let Create;
let lastBooking;

beforeAll(async () => {
    vi.resetModules();
    Create = (await import("@/Pages/Admin/Booking/Create.vue")).default;
});

const trips = [
    { id: 1, name: "Verona", format: "individual", departures: [] },
    { id: 2, name: "Bordeaux", format: "individual", departures: [] },
];

const mountCreate = (fromQuote) => mount(Create, {
    props: { trips, fromQuote },
    global: {
        mocks: { route: (name, id) => `/${name}/${id}` },
        stubs: {
            Admin: { template: "<div><slot /></div>" },
            Select: true,
            BookingForm: {
                props: ["booking"],
                setup(props) {
                    lastBooking = props.booking;
                },
                template: "<div />",
            },
        },
    },
});

// As BookingController sends it, amounts in cents
const quote = (attributes = {}) => ({
    id: 12,
    title: "Bordeaux in mei",
    trip_id: 2,
    departure_date: "2027-05-12",
    return_date: "2027-05-17",
    adults: 3,
    children: 1,
    cost_items: [
        { category: "train", label: "Trein", amount_per_person: 42360, quantity: 4, outside_margin: false, has_own_quantity: false },
        { category: "ticket", label: "Museum", amount_per_person: 1550, quantity: 2, outside_margin: true, has_own_quantity: true },
    ],
    margin_basis_points: 1250,
    margin_amount: null,
    fee_per_person: 7550,
    final_price: 198050,
    name: "Anne van der Berg",
    email: "anne@example.com",
    phone: "0612345678",
    ...attributes,
});

describe("Making a booking from a quote", () => {
    it("starts with the trip, dates and travelers of the quote", async () => {
        const wrapper = mountCreate(quote());
        await nextTick();

        expect(lastBooking.price_calculation_id).toBe(12);
        expect(lastBooking.trip.id).toBe(2);
        // How the dates are sent: the same day, whatever the time zone
        expect(toDateString(lastBooking.departure_date)).toBe("2027-05-12");
        expect(toDateString(lastBooking.return_date)).toBe("2027-05-17");
        expect(lastBooking.travelers.adults).toHaveLength(3);
        expect(lastBooking.travelers.children).toHaveLength(1);
        expect(wrapper.find('[data-testid="from-quote"]').text()).toContain("Bordeaux in mei");
        expect(wrapper.find('[data-testid="from-quote"] a').attributes("href")).toBe("/admin.price-calculations.quote.edit/12");
        // The quote is for this trip
        expect(wrapper.find("select-stub").exists()).toBe(false);
    });

    it("starts with the costs and margins of the quote, in euros", () => {
        mountCreate(quote());

        expect(lastBooking.cost_items).toEqual([
            { category: "train", label: "Trein", amount_per_person: 423.6, quantity: 4, outside_margin: false },
            { category: "ticket", label: "Museum", amount_per_person: 15.5, quantity: 2, outside_margin: true },
        ]);
        expect(lastBooking.margin_percentage).toBe(12.5);
        expect(lastBooking.margin_amount).toBeNull();
        expect(lastBooking.fee_per_person).toBe(75.5);
        expect(lastBooking.final_price).toBe(1980.5);
    });

    it("starts with what is known of the customer", () => {
        mountCreate(quote());

        expect(lastBooking.travelers.adults[0]).toMatchObject({ first_name: "Anne", last_name: "van der Berg" });
        expect(lastBooking.contact).toMatchObject({ email: "anne@example.com", phone: "0612345678" });

        mountCreate(quote({ name: null, email: null, phone: null }));

        expect(lastBooking.travelers.adults[0]).toMatchObject({ first_name: "", last_name: "" });
        expect(lastBooking.contact).toMatchObject({ email: "", phone: "" });
    });

    it("starts as before without a quote", () => {
        const wrapper = mountCreate(null);

        expect(lastBooking.price_calculation_id).toBeNull();
        expect(lastBooking.trip.id).toBe(1);
        expect(lastBooking.margin_amount).toBe(250);
        expect(wrapper.find('[data-testid="from-quote"]').exists()).toBe(false);
        expect(wrapper.find("select-stub").exists()).toBe(true);
    });
});
