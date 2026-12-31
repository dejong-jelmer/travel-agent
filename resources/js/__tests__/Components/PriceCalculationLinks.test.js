import { describe, it, expect, vi, beforeEach } from "vitest";
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import Index from "@/Pages/Admin/PriceCalculations/Index.vue";
import RequestEdit from "@/Pages/Admin/Request/Edit.vue";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { locale: "nl" } }),
    useForm: (data) => reactive({ ...data, errors: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const route = (name, parameters) => `/${name}/${JSON.stringify(parameters ?? "")}`;
beforeEach(() => vi.stubGlobal("route", route));

const mountPage = (page, props) => mount(page, {
    props,
    global: {
        mocks: { $t: (key) => key, route },
        directives: { tippy: {} },
        stubs: {
            Admin: { template: "<div><slot /></div>" },
            // Only what the page itself puts in the cells
            DataTable: {
                props: ["data", "columns"],
                template: `<div><div v-for="row in data" :key="row.id">
                    <span v-for="column in columns" :key="column.key" :data-testid="column.key">
                        <slot :name="'cell-' + column.key" :row="row">{{ row[column.key] }}</slot>
                    </span>
                </div></div>`,
            },
            DropdownMenu: true,
            IconLink: true,
            FormSubmit: true,
            Select: true,
            TextArea: true,
            Button: true,
            TripRequestStatusBadge: true,
        },
    },
});
const text = (wrapper, selector) => wrapper.find(selector).text().replace(/\s+/g, " ");

describe("The list of saved calculations", () => {
    const mountIndex = (data) => mountPage(Index, {
        calculations: { data, links: [] },
        filters: { search: "", sort: null, direction: "desc" },
        totalCalculations: data.length,
    });

    it("shows the price in total and per person, and opens the calculation", () => {
        const wrapper = mountIndex([
            { id: 12, title: "Bordeaux in juni", trip: "Bordeaux", request: null, travelers: 3, price: 100000, updated_at: "24-12-2026" },
        ]);

        expect(text(wrapper, '[data-testid="price"]')).toBe("€ 1.000,00 € 333,33 p.p.");
        expect(wrapper.find('[data-testid="title"] a').attributes("href")).toBe(route("admin.price-calculations.edit", 12));
    });

    it("points to the calculator while there is nothing saved", () => {
        expect(mountIndex([]).find("a").attributes("href")).toBe(route("admin.price-calculator"));
    });
});

describe("The calculations on a request", () => {
    const mountRequest = (calculations) => mountPage(RequestEdit, {
        tripRequest: { id: 31, name: "Anne de Vries", status: "new", notes: null, booking_id: null },
        calculations,
        statusOptions: [],
        bookingOptions: [],
    });

    it("lists the saved ones with their price", () => {
        const wrapper = mountRequest([{ id: 12, title: "Eerste klas", display_price: 150000 }]);

        expect(text(wrapper, '[data-testid="calculations"] a')).toBe("Eerste klas");
        expect(text(wrapper, '[data-testid="calculations"] span')).toBe("€ 1.500,00");
        expect(wrapper.find('[data-testid="calculations"] a').attributes("href")).toBe(route("admin.price-calculations.edit", 12));
    });

    it("starts a calculation for this request", () => {
        const wrapper = mountRequest([]);

        expect(wrapper.find('[data-testid="calculations"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="calculate-price"]').attributes("href"))
            .toBe(route("admin.price-calculator", { trip_request: 31 }));
    });
});
