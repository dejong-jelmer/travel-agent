import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripIncluded from "@/Components/Organisms/TripIncluded.vue";

const lists = { includedItems: ["Treinreis"], excludedItems: ["Maaltijden"], optionalItems: ["Fietshuur"] };

const mountIncluded = (props = lists) => mount(TripIncluded, { props, global: { directives: { reveal: {} } } });

const headings = (wrapper) => wrapper.findAll("h3").map((heading) => heading.text());

describe("TripIncluded", () => {
    it("names the section with the eyebrow and shows the three lists in order", () => {
        const wrapper = mountIncluded();
        const eyebrow = wrapper.get("#trip-included-heading");

        expect(wrapper.get("section").attributes("aria-labelledby")).toBe("trip-included-heading");
        expect(eyebrow.text()).toBe("Wat zit erbij");
        expect(headings(wrapper)).toEqual(["Inbegrepen", "Niet inbegrepen", "Optioneel bij te boeken"]);
    });

    it("puts included and excluded side by side in one row, optional below it", () => {
        const wrapper = mountIncluded();
        const row = wrapper.get(".flex-wrap");

        expect(row.findAll("h3").map((heading) => heading.text())).toEqual(["Inbegrepen", "Niet inbegrepen"]);
        const cards = row.findAll(":scope > div");

        expect(cards).toHaveLength(2);
        cards.forEach((card) => expect(card.classes()).toContain("flex-[1_1_280px]"));
    });

    it("leaves out the optional card without optional items", () => {
        const wrapper = mountIncluded({ ...lists, optionalItems: [] });

        expect(headings(wrapper)).toEqual(["Inbegrepen", "Niet inbegrepen"]);
    });

    it("leaves out the row when only optional items are left", () => {
        const wrapper = mountIncluded({ includedItems: [], excludedItems: [], optionalItems: ["Fietshuur"] });

        expect(wrapper.find(".flex-wrap").exists()).toBe(false);
        expect(headings(wrapper)).toEqual(["Optioneel bij te boeken"]);
    });

    it("renders nothing without any items", () => {
        const wrapper = mountIncluded({ includedItems: [], excludedItems: [], optionalItems: [] });

        expect(wrapper.find("section").exists()).toBe(false);
    });
});
