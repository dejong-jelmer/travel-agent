import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripItinerary from "@/Components/Organisms/TripItinerary.vue";
import NightTrainIcon from "@/Icons/NightTrainIcon.vue";

const items = [
    { id: 1, type: "train", day_from: 1, day_to: null, title: "Met de trein naar Bordeaux", description: "Vanaf Utrecht via Parijs.", accommodation_label: "Je verblijft in Bordeaux", remark: null, image: null },
    { id: 2, type: "stay", day_from: 2, day_to: 4, title: "De wijnen van Saint-Émilion", description: "Fietsen tussen de wijngaarden.", accommodation_label: null, remark: null, image: null },
];

const mountItinerary = (props = { items }) => mount(TripItinerary, {
    props,
    global: { stubs: { BaseCard: { template: "<section><slot /></section>" }, SectionHeader: { template: "<h2><slot /></h2>" }, ResponsiveImage: true } },
});

const dayButtons = (wrapper) => wrapper.findAll("h3 button");
const bodyOf = (wrapper, button) => wrapper.get(`#${button.attributes("aria-controls")}`);
const isShown = (element) => element.element.style.display !== "none";

describe("TripItinerary", () => {
    it("starts with every day collapsed to its header, the text still in the page", () => {
        const wrapper = mountItinerary();
        const [first, second] = dayButtons(wrapper);

        // The heading holds only the title; the day label stands right before it, outside the heading
        const headings = wrapper.findAll("h3");
        expect(headings.map((heading) => heading.text())).toEqual(["Met de trein naar Bordeaux", "De wijnen van Saint-Émilion"]);
        expect(first.text()).toBe("Met de trein naar Bordeaux");
        expect(headings[0].element.previousElementSibling.textContent.trim()).toBe("Dag 1 · Reisdag");
        expect(headings[1].element.previousElementSibling.textContent.trim()).toBe("Dag 2-4");
        // The label describes the button, so it is read with it when tabbing through the days
        expect(wrapper.get(`#${first.attributes("aria-describedby")}`).text()).toBe("Dag 1 · Reisdag");
        expect(first.attributes("aria-label")).toBeUndefined();
        // The button still covers the whole header, label and chevron included
        expect(first.classes()).toEqual(expect.arrayContaining(["after:absolute", "after:inset-0"]));
        // The accommodation sits below the header, outside the button, and stays visible while the day is collapsed
        expect(first.text()).not.toContain("Je verblijft in Bordeaux");
        expect(wrapper.findAll("li > div > p")[0].text()).toBe("Je verblijft in Bordeaux");
        for (const button of [first, second]) {
            expect(button.attributes("aria-expanded")).toBe("false");
            expect(isShown(bodyOf(wrapper, button))).toBe(false);
        }
        expect(bodyOf(wrapper, first).text()).toContain("Vanaf Utrecht via Parijs.");
    });

    it("opens and closes a day on a click on its header, leaving the other days as they are", async () => {
        const wrapper = mountItinerary();
        const [first, second] = dayButtons(wrapper);

        await first.trigger("click");
        expect(first.attributes("aria-expanded")).toBe("true");
        expect(isShown(bodyOf(wrapper, first))).toBe(true);

        await second.trigger("click");
        expect(isShown(bodyOf(wrapper, first))).toBe(true);
        expect(isShown(bodyOf(wrapper, second))).toBe(true);

        await first.trigger("click");
        expect(first.attributes("aria-expanded")).toBe("false");
        expect(isShown(bodyOf(wrapper, first))).toBe(false);
        expect(isShown(bodyOf(wrapper, second))).toBe(true);
    });

    it("expands every day at once, and collapses them all again", async () => {
        const wrapper = mountItinerary();
        const toggleAll = wrapper.get('[data-testid="itinerary-toggle-all"]');

        // With only some days open the button still offers to expand all
        await dayButtons(wrapper)[0].trigger("click");
        expect(toggleAll.text()).toBe("Alles uitklappen");

        await toggleAll.trigger("click");
        expect(dayButtons(wrapper).every((button) => button.attributes("aria-expanded") === "true")).toBe(true);
        expect(toggleAll.text()).toBe("Alles inklappen");

        await toggleAll.trigger("click");
        expect(dayButtons(wrapper).every((button) => button.attributes("aria-expanded") === "false")).toBe(true);
        expect(toggleAll.text()).toBe("Alles uitklappen");
    });

    it("keeps the rail line between the days while they are collapsed", () => {
        const rails = mountItinerary().findAll("li > div[aria-hidden]");

        expect(rails[0].findAll("span")).toHaveLength(2);
        expect(rails[1].findAll("span")).toHaveLength(1);
    });

    it("shows a night train next to the accommodation of a night train, and a bed next to any other", () => {
        const wrapper = mountItinerary({
            items: [
                { ...items[0], type: "night_train", accommodation_label: "Je overnacht in de Nightjet" },
                { ...items[1], id: 3, accommodation_label: "Je verblijft in Bordeaux" },
            ],
        });
        const [nightTrain, stay] = wrapper.findAll("li > div > p");

        expect(nightTrain.text()).toBe("Je overnacht in de Nightjet");
        expect(nightTrain.findComponent(NightTrainIcon).exists()).toBe(true);
        expect(stay.findComponent(NightTrainIcon).exists()).toBe(false);
        expect(stay.find("svg").exists()).toBe(true);
    });
});
