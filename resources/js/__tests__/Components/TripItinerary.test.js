import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripItinerary from "@/Components/Organisms/TripItinerary.vue";
import NightTrainIcon from "@/Icons/NightTrainIcon.vue";

const items = [
    { id: 1, type: "train", day_from: 1, day_to: null, title: "Met de trein naar Bordeaux", description: "Vanaf Utrecht via Parijs.", accommodation_label: "Je verblijft in Bordeaux", remark: null, image: null },
    { id: 2, type: "stay", day_from: 2, day_to: 4, title: "De wijnen van Saint-Émilion", description: "Fietsen tussen de wijngaarden.", accommodation_label: null, remark: null, image: null },
];

// A trip of `count` stays, one day each
const days = (count) => Array.from({ length: count }, (_, index) => ({
    ...items[1], id: index + 1, day_from: index + 1, day_to: null, title: `Dag ${index + 1}`,
}));

const mountItinerary = (props = { items }) => mount(TripItinerary, { props, global: { directives: { reveal: {} } } });

const markers = (wrapper) => wrapper.findAll("li > div:first-child > span:first-child");
const lines = (wrapper) => wrapper.findAll("li").map((day) => day.find("div:first-child > span:nth-child(2)"));

describe("TripItinerary", () => {
    it("names the section with the eyebrow and an aria-label, without a visible heading", () => {
        const wrapper = mountItinerary();
        const section = wrapper.get("section");

        expect(section.attributes("aria-label")).toBe("Dag tot dag");
        expect(section.get("p").text()).toBe("Dag tot dag");
        expect(section.find("h2").exists()).toBe(false);
    });

    it("renders the days as an ordered list with their label, title and text, all visible", () => {
        const wrapper = mountItinerary();
        const days = wrapper.findAll("ol > li");

        expect(days).toHaveLength(2);
        expect(wrapper.findAll("h3").map((heading) => heading.text())).toEqual(["Met de trein naar Bordeaux", "De wijnen van Saint-Émilion"]);
        expect(wrapper.findAll("h3")[0].element.previousElementSibling.textContent.trim()).toBe("Dag 1 · Reisdag");
        expect(wrapper.findAll("h3")[1].element.previousElementSibling.textContent.trim()).toBe("Dag 2-4");
        expect(days[0].text()).toContain("Vanaf Utrecht via Parijs.");
        expect(wrapper.find("button").exists()).toBe(false);
    });

    it("shows the day in the marker of a stay as visible content, and only the last marker in amber", () => {
        const wrapper = mountItinerary();
        const [first, last] = markers(wrapper);

        expect(last.text()).toBe("2-4");
        expect(wrapper.findAll("li > div:first-child").every((rail) => rail.attributes("aria-hidden") === undefined)).toBe(true);
        expect(last.attributes("aria-hidden")).toBeUndefined();
        expect(first.classes()).toContain("bg-brand-primary");
        expect(last.classes()).toEqual(expect.arrayContaining(["bg-brand-accent", "text-brand-text"]));
    });

    it("marks optional days without a day number, with their count in the label and an open dashed marker with a plus", () => {
        const wrapper = mountItinerary({
            items: [
                { ...items[1], id: 3, type: "optional", day_from: null, day_to: null, day_count: 1, title: "Een dag extra in Verona" },
                { ...items[1], id: 4, type: "optional", day_from: null, day_to: null, day_count: 2, title: "Twee dagen extra in Parijs" },
            ],
        });
        const labels = wrapper.findAll("h3").map((heading) => heading.element.previousElementSibling.textContent.trim());
        const optional = markers(wrapper)[1];

        expect(labels).toEqual(["Optioneel · 1 extra dag", "Optioneel · 2 extra dagen"]);
        expect(optional.text()).toBe("");
        expect(optional.find("svg").exists()).toBe(true);
        expect(optional.classes()).toEqual(expect.arrayContaining(["border-dashed", "border-brand-primary", "text-brand-primary"]));
        expect(optional.classes()).not.toContain("bg-brand-accent");
        expect(optional.classes()).not.toContain("bg-brand-primary");
    });

    it.each([
        [3, 2],
        [7, 4],
        [12, 6],
    ])("puts %i days in two columns of %i rows that read downwards", (count, rows) => {
        const wrapper = mountItinerary({ items: days(count) });

        expect(wrapper.get("ol").attributes("style")).toContain(`grid-template-rows: repeat(${rows}, auto)`);
        expect(wrapper.get("ol").classes()).toEqual(expect.arrayContaining(["desktop:grid", "desktop:grid-cols-2", "desktop:grid-flow-col"]));

        // A dashed line under every day but the last; from desktop on none under the last day of the left column
        const dayLines = lines(wrapper);
        expect(dayLines[count - 1].exists()).toBe(false);
        dayLines.slice(0, -1).forEach((line, index) => {
            expect(line.exists()).toBe(true);
            expect(line.classes().includes("desktop:hidden")).toBe(index === rows - 1);
        });
    });

    it("shows a night train next to the accommodation of a night train, and a bed next to any other", () => {
        const wrapper = mountItinerary({
            items: [
                { ...items[0], type: "night_train", accommodation_label: "Je overnacht in de Nightjet" },
                { ...items[1], id: 3, accommodation_label: "Je verblijft in Bordeaux" },
            ],
        });
        const [nightTrain, stay] = wrapper.findAll("li > div:last-child > p:nth-of-type(2)");

        expect(nightTrain.text()).toBe("Je overnacht in de Nightjet");
        expect(nightTrain.findComponent(NightTrainIcon).exists()).toBe(true);
        expect(stay.findComponent(NightTrainIcon).exists()).toBe(false);
        expect(stay.find("svg").exists()).toBe(true);
    });

    it("renders nothing without itinerary", () => {
        expect(mountItinerary({ items: [] }).find("section").exists()).toBe(false);
    });
});
