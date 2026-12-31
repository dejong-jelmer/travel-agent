import { describe, it, expect, vi, beforeAll, beforeEach } from "vitest";
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";

const pageProps = {
    locale: "nl",
    cost_categories: [{ id: "train", name: "Trein" }],
    default_margin_basis_points: 2000,
    default_margin_amount: null,
    default_fee_per_person: null,
    fees_and_funds: { booking_fee: 2500, guarantee_fund: 0, emergency_fund: 500 },
    tripOptions: [{ id: "4", name: "Bordeaux" }],
    requestOptions: [{ id: "31", name: "Anne de Vries – Bordeaux" }],
};

// The requests the page sends, as { method, url, data }
let sent;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: pageProps }),
    useForm: (data) => {
        const send = (method) => (url) => sent.push({
            method,
            url,
            // As Inertia sends it: JSON, where NaN becomes null
            data: JSON.parse(JSON.stringify(form.transformer(
                Object.fromEntries(Object.keys(data).map((key) => [key, form[key]])),
            ))),
        });
        const form = reactive({
            ...data,
            errors: {},
            clearErrors: vi.fn(),
            transform(callback) {
                form.transformer = callback;
                return form;
            },
            post: send("post"),
            put: send("put"),
        });
        return form;
    },
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

let PriceCalculator;

beforeAll(async () => {
    vi.resetModules();
    PriceCalculator = (await import("@/Pages/Admin/PriceCalculator.vue")).default;
});

beforeEach(() => {
    sent = [];
    vi.stubGlobal("route", (name, id) => `/${name}/${id ?? ""}`);
});

const mountCalculator = (props = {}) => mount(PriceCalculator, {
    props: { ...pageProps, ...props },
    global: {
        mocks: { $t: (key) => key, route: (name, id) => `/${name}/${id ?? ""}` },
        directives: { tippy: {} },
        stubs: {
            Admin: { template: "<div><slot /></div>" },
            IconLink: true,
            FormSubmit: { template: '<button data-testid="save" />' },
            Button: { template: '<button data-testid="save-as-copy" />' },
            Select: {
                props: ["modelValue", "name", "options"],
                emits: ["update:modelValue"],
                template: `<select :name="name" :value="modelValue" @change="$emit('update:modelValue', $event.target.value)">
                    <option v-for="option in options" :key="option.id" :value="option.id">{{ option.name }}</option>
                </select>`,
            },
            Checkbox: {
                props: ["modelValue"],
                emits: ["update:modelValue"],
                template: '<input type="checkbox" :checked="modelValue" @change="$emit(\'update:modelValue\', $event.target.checked)" />',
            },
            Input: {
                props: ["modelValue", "name"],
                emits: ["update:modelValue"],
                template: '<input :name="name" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
            },
        },
    },
});

const input = (wrapper, name) => wrapper.find(`input[name="${name}"]`);
const addItem = (wrapper) => wrapper.findAll("button").find((button) => button.text().includes("add_item")).trigger("click");
const text = (wrapper, id) => wrapper.find(`[data-testid="${id}"]`).text().replace(/\s+/g, " ");

describe("PriceCalculator", () => {
    it("shows the price per person and the margin that is left", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "cost_items.0.amount_per_person").setValue("400");

        // 2 x 400 = 800 cost, / 0.8 = 1000, + 30 fees and funds = 1030
        expect(text(wrapper, "price-per-person")).toBe("€ 515,00");
        // The booking fee of 25 is margin too: 225 of 1025, of which 21/121 is VAT
        expect(text(wrapper, "remaining-margin")).toBe("€ 225,00 (22%)");
        expect(text(wrapper, "vat")).toBe("€ 39,05");
        expect(text(wrapper, "profit")).toBe("€ 185,95");
    });

    it("adds up amounts with a comma", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "adults").setValue("1");

        const amounts = ["79", "130", "423,6", "70", "180", "23", "107"];
        for (const [index, amount] of amounts.entries()) {
            if (index > 0) await addItem(wrapper);
            await input(wrapper, `cost_items.${index}.amount_per_person`).setValue(amount);
        }

        expect(wrapper.text().replace(/\s+/g, " ")).toContain("total_cost€ 1.012,60");
    });

    it("leaves out a price of your own that cannot be read", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "cost_items.0.amount_per_person").setValue("400");
        await input(wrapper, "final_price").setValue("1.0.0");

        expect(text(wrapper, "price-per-person")).toBe("€ 515,00");
    });

    it("shows what is left of the margin at a price of your own", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "cost_items.0.amount_per_person").setValue("400");
        await input(wrapper, "final_price").setValue("780");

        expect(text(wrapper, "price-per-person")).toBe("€ 390,00");
        expect(text(wrapper, "remaining-margin")).toBe("€ -25,00 (-3,2%)");
        // No VAT on a loss
        expect(text(wrapper, "vat")).toBe("€ 0,00");
        expect(text(wrapper, "profit")).toBe("€ -25,00");
    });

    it("taxes only the part of the trip within the EU", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "cost_items.0.amount_per_person").setValue("400");

        await input(wrapper, "eu_percentage").setValue("0");
        expect(text(wrapper, "vat")).toBe("€ 0,00");
        expect(text(wrapper, "profit")).toBe("€ 225,00");

        await input(wrapper, "eu_percentage").setValue("");
        expect(text(wrapper, "vat")).toBe("€ 39,05");
    });

    it("makes no margin on a cost item outside the margin", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "cost_items.0.amount_per_person").setValue("400");
        await wrapper.find('input[type="checkbox"]').setValue(true);

        // 800 at cost + 30 fees and funds; the booking fee is all the margin there is
        expect(text(wrapper, "price-per-person")).toBe("€ 415,00");
        expect(text(wrapper, "remaining-margin")).toBe("€ 25,00 (100%)");
    });

    it("lets the quantities follow the number of travelers", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "children").setValue("1");
        expect(input(wrapper, "cost_items.0.quantity").element.value).toBe("3");

        await addItem(wrapper);
        expect(input(wrapper, "cost_items.1.quantity").element.value).toBe("3");
    });

    it("keeps a quantity that was typed by hand", async () => {
        const wrapper = mountCalculator();
        // Also when it happens to equal the number of travelers later on
        await input(wrapper, "cost_items.0.quantity").setValue("1");
        await input(wrapper, "adults").setValue("1");
        await input(wrapper, "adults").setValue("4");

        expect(input(wrapper, "cost_items.0.quantity").element.value).toBe("1");
    });

    it("has no price per person without travelers", async () => {
        const wrapper = mountCalculator();
        await input(wrapper, "adults").setValue("");

        expect(text(wrapper, "price-per-person")).toBe("–");
    });
});

describe("Saving a calculation", () => {
    const savedCalculation = {
        id: 12,
        title: "Bordeaux in juni",
        trip_id: 4,
        trip_request_id: 31,
        adults: 3,
        children: 1,
        cost_items: [
            { category: "train", label: "Trein", amount_per_person: 42360, quantity: 4, outside_margin: false, has_own_quantity: false },
            { category: "ticket", label: "Kamers", amount_per_person: 18000, quantity: 2, outside_margin: true, has_own_quantity: true },
        ],
        margin_basis_points: 1250,
        margin_amount: null,
        fee_per_person: 7550,
        final_price: 250000,
        eu_percentage: 60,
        created_at_formatted: "24-12-2026",
    };

    const field = (wrapper, name) => wrapper.find(`[name="${name}"]`);
    const click = (wrapper, id) => wrapper.find(`[data-testid="${id}"]`).trigger("click");

    it("saves a new calculation, with the amounts in cents", async () => {
        const wrapper = mountCalculator();
        await field(wrapper, "title").setValue("Bordeaux in juni");
        await field(wrapper, "trip_id").setValue("4");
        await field(wrapper, "cost_items.0.label").setValue("Trein");
        await field(wrapper, "cost_items.0.amount_per_person").setValue("423,6");
        await field(wrapper, "fee_per_person").setValue("75,50");
        await click(wrapper, "save");

        expect(sent).toEqual([{
            method: "post",
            url: "/admin.price-calculations.store/",
            data: {
                adults: 2,
                children: 0,
                cost_items: [{ category: "train", label: "Trein", amount_per_person: 42360, quantity: 2, outside_margin: false }],
                margin_percentage: 20,
                margin_amount: null,
                fee_per_person: 7550,
                final_price: null,
                eu_percentage: 100,
                title: "Bordeaux in juni",
                trip_id: "4",
                trip_request_id: "",
            },
        }]);
    });

    it("opens a saved calculation as it was saved", async () => {
        const wrapper = mountCalculator({ savedCalculation });

        const values = {
            adults: "3",
            children: "1",
            "cost_items.0.amount_per_person": "423.6",
            "cost_items.1.quantity": "2",
            margin_percentage: "12.5",
            margin_amount: "",
            fee_per_person: "75.5",
            final_price: "2500",
            eu_percentage: "60",
            title: "Bordeaux in juni",
            trip_id: "4",
            trip_request_id: "31",
        };
        for (const [name, value] of Object.entries(values)) {
            expect(field(wrapper, name).element.value.replace(",", "."), name).toBe(value);
        }
        expect(wrapper.find("h1").text()).toBe("Bordeaux in juni");
        expect(wrapper.find('[data-testid="linked-request"] a').attributes("href")).toBe("/admin.trip-requests.edit/31");

        await click(wrapper, "save");
        expect(sent[0]).toMatchObject({ method: "put", url: "/admin.price-calculations.update/12" });

        // Nothing changed, so what is sent is what was saved
        const { id, margin_basis_points, created_at_formatted, ...columns } = savedCalculation;
        expect(sent[0].data).toEqual({ ...columns, margin_percentage: 12.5, trip_id: "4", trip_request_id: "31" });
    });

    it("has no trip anymore when that trip is deleted", async () => {
        const wrapper = mountCalculator({ savedCalculation, tripOptions: [] });
        await click(wrapper, "save");

        expect(field(wrapper, "trip_id").element.value).toBe("");
        expect(sent[0].data.trip_id).toBe("");
    });

    it("keeps a quantity that was typed by hand after opening it again", async () => {
        const wrapper = mountCalculator({ savedCalculation });
        await field(wrapper, "adults").setValue("5");

        expect(field(wrapper, "cost_items.0.quantity").element.value).toBe("6");
        expect(field(wrapper, "cost_items.1.quantity").element.value).toBe("2");
    });

    it("saves a copy next to the calculation, under a title of its own", async () => {
        const wrapper = mountCalculator({ savedCalculation });
        await field(wrapper, "adults").setValue("2");
        await click(wrapper, "save-as-copy");
        await field(wrapper, "title").setValue("Bordeaux met zijn tweeën");
        await click(wrapper, "save-as-copy");

        expect(sent.map(({ method, url }) => `${method} ${url}`)).toEqual(Array(2).fill("post /admin.price-calculations.store/"));
        expect(sent.map(({ data }) => data.title)).toEqual(["Bordeaux in juni (kopie)", "Bordeaux met zijn tweeën"]);
        expect(sent[0].data.adults).toBe("2");
    });

    it("has nothing to copy before it is saved", () => {
        expect(mountCalculator().find('[data-testid="save-as-copy"]').exists()).toBe(false);
    });

    it("makes a quote only from what is saved", async () => {
        expect(mountCalculator().find('[data-testid="make-quote"]').exists()).toBe(false);

        const wrapper = mountCalculator({ savedCalculation });
        expect(wrapper.find('[data-testid="make-quote"]').attributes("href")).toBe("/admin.price-calculations.quote.edit/12");

        wrapper.vm.calculation.isDirty = true;
        await nextTick();
        expect(wrapper.find('[data-testid="make-quote"]').exists()).toBe(false);
    });

    it("does not save an amount that cannot be read", async () => {
        const wrapper = mountCalculator({ savedCalculation });
        await field(wrapper, "final_price").setValue("12,3,4");
        await click(wrapper, "save");
        await click(wrapper, "save-as-copy");
        expect(sent).toEqual([]);

        await field(wrapper, "final_price").setValue("");
        await click(wrapper, "save");
        expect(sent[0].data.final_price).toBeNull();
    });

    it("starts with the trip and the travelers of the request it is made for", () => {
        const wrapper = mountCalculator({ fromRequest: { id: 31, trip_id: 4, travelers_count: 3 } });

        expect(field(wrapper, "adults").element.value).toBe("3");
        expect(field(wrapper, "cost_items.0.quantity").element.value).toBe("3");
        expect(field(wrapper, "trip_id").element.value).toBe("4");
        expect(field(wrapper, "trip_request_id").element.value).toBe("31");
        expect(wrapper.find('[data-testid="linked-request"]').exists()).toBe(true);
    });

    it("starts with two adults when the request does not say how many", () => {
        const wrapper = mountCalculator({ fromRequest: { id: 31, trip_id: null, travelers_count: null } });

        expect(field(wrapper, "adults").element.value).toBe("2");
        expect(field(wrapper, "trip_id").element.value).toBe("");
    });
});
