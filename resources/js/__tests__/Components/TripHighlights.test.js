import { describe, it, expect, vi, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import TripHighlights from "@/Components/Organisms/TripHighlights.vue";

const highlightList = (count) => Array.from({ length: count }, (_, index) => ({
    title: `Highlight ${index + 1}`, description: null, category: null, icon: null, label: null,
}));

const mountHighlights = (props = {}) => mount(TripHighlights, {
    props: { heading: "Wat je er kunt ontdekken", highlights: highlightList(11), ...props },
    global: {
        stubs: { BaseCard: { template: "<article><slot /></article>" }, HighlightIcon: true },
        directives: { reveal: {} },
    },
});

const shownTitles = (wrapper) => wrapper.findAll("article")
    .filter((card) => card.element.style.display !== "none")
    .map((card) => card.text());

describe("TripHighlights", () => {
    afterEach(() => vi.restoreAllMocks());

    it("shows the first four highlights, the rest still in the page", () => {
        const wrapper = mountHighlights();

        expect(shownTitles(wrapper)).toEqual(["Highlight 1", "Highlight 2", "Highlight 3", "Highlight 4"]);
        expect(wrapper.findAll("article")).toHaveLength(11);
        expect(wrapper.text()).toContain("Highlight 11");
    });

    it("shows the others behind a button that counts them, and hides them again", async () => {
        const wrapper = mountHighlights();
        const button = wrapper.get('[data-testid="highlights-toggle"]');

        expect(button.text()).toBe("Toon nog 7");
        expect(button.attributes("aria-expanded")).toBe("false");
        expect(wrapper.get(`#${button.attributes("aria-controls")}`).findAll("article")).toHaveLength(11);

        await button.trigger("click");
        expect(shownTitles(wrapper)).toHaveLength(11);
        expect(button.text()).toBe("Toon minder");
        expect(button.attributes("aria-expanded")).toBe("true");

        await button.trigger("click");
        expect(shownTitles(wrapper)).toHaveLength(4);
        expect(button.text()).toBe("Toon nog 7");
    });

    it("shows no button with four highlights or fewer", () => {
        expect(mountHighlights({ highlights: highlightList(4) }).find('[data-testid="highlights-toggle"]').exists()).toBe(false);
        expect(mountHighlights({ highlights: highlightList(2) }).find('[data-testid="highlights-toggle"]').exists()).toBe(false);
    });

    it("takes the number shown at first from a prop", () => {
        const wrapper = mountHighlights({ initialCount: 6 });

        expect(shownTitles(wrapper)).toHaveLength(6);
        expect(wrapper.get('[data-testid="highlights-toggle"]').text()).toBe("Toon nog 5");
    });

    it("scrolls back to the heading when collapsing leaves it above the window", async () => {
        const wrapper = mountHighlights();
        const section = wrapper.get("section").element;
        section.scrollIntoView = vi.fn();
        const button = wrapper.get('[data-testid="highlights-toggle"]');

        await button.trigger("click");
        expect(section.scrollIntoView).not.toHaveBeenCalled();

        vi.spyOn(section, "getBoundingClientRect").mockReturnValue({ top: -600 });
        await button.trigger("click");
        await new Promise((resolve) => setTimeout(resolve));
        expect(section.scrollIntoView).toHaveBeenCalledWith(expect.objectContaining({ block: "start" }));
    });

    it("stays put when the heading is still in view after collapsing", async () => {
        const wrapper = mountHighlights();
        const section = wrapper.get("section").element;
        section.scrollIntoView = vi.fn();
        vi.spyOn(section, "getBoundingClientRect").mockReturnValue({ top: 200 });
        const button = wrapper.get('[data-testid="highlights-toggle"]');

        await button.trigger("click");
        await button.trigger("click");
        await new Promise((resolve) => setTimeout(resolve));
        expect(section.scrollIntoView).not.toHaveBeenCalled();
    });
});
