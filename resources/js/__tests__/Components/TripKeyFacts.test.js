import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripKeyFacts from "@/Components/Organisms/TripKeyFacts.vue";

const facts = [
    { label: "Duur", value: "8 dagen" },
    { label: "Vervoer", value: "Trein" },
    { value: "Inclusief ontbijt" },
];

describe("TripKeyFacts", () => {
    it("shows a row per fact, the value alone when the fact has no label", () => {
        const wrapper = mount(TripKeyFacts, { props: { facts } });

        const rows = wrapper.findAll('[data-testid="key-facts-list"] > li');
        expect(rows.map((row) => row.findAll("span").map((span) => span.text()))).toEqual([
            ["Duur", "8 dagen"],
            ["Vervoer", "Trein"],
            ["Inclusief ontbijt"],
        ]);
    });

    it("renders nothing without facts", () => {
        const wrapper = mount(TripKeyFacts, { props: { facts: [] } });

        expect(wrapper.find("section").exists()).toBe(false);
    });

    it("fades the bottom edge of the list while there is more below", async () => {
        const wrapper = mount(TripKeyFacts, { props: { facts } });
        const list = wrapper.find('[data-testid="key-facts-list"]');
        const fade = () => wrapper.find('[data-testid="key-facts-fade"]').classes();
        Object.defineProperty(list.element, "clientHeight", { configurable: true, value: 160 });
        Object.defineProperty(list.element, "scrollHeight", { configurable: true, value: 400 });

        list.element.scrollTop = 0;
        await list.trigger("scroll");
        expect(fade()).toContain("opacity-100");

        list.element.scrollTop = 240;
        await list.trigger("scroll");
        expect(fade()).toContain("opacity-0");
    });
});
