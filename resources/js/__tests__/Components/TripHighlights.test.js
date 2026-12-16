import { describe, it, expect, vi, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import TripHighlights from "@/Components/Organisms/TripHighlights.vue";
import Highlight from "@/Components/Molecules/Highlight.vue";

const highlightList = (count) => Array.from({ length: count }, (_, index) => ({
    title: `Highlight ${index + 1}`, description: null, category: null, icon: null,
}));

const mountHighlights = (props = {}) => mount(TripHighlights, {
    props: { heading: "Wat je er kunt ontdekken", highlights: highlightList(20), ...props },
    global: {
        components: { Highlight },
        stubs: { HighlightIcon: true },
        directives: { reveal: {} },
    },
});

const shownTitles = (wrapper) => wrapper.findAll("li")
    .filter((item) => item.element.style.display !== "none")
    .map((item) => item.get("h3").text());

describe("TripHighlights", () => {
    afterEach(() => vi.restoreAllMocks());

    it("shows the first six highlights, the rest still in the page", () => {
        const wrapper = mountHighlights();

        expect(shownTitles(wrapper)).toEqual(["Highlight 1", "Highlight 2", "Highlight 3", "Highlight 4", "Highlight 5", "Highlight 6"]);
        expect(wrapper.findAll("li")).toHaveLength(20);
        expect(wrapper.text()).toContain("Highlight 20");
    });

    it("shows the name and the line under it, and the heading as the eyebrow", () => {
        const wrapper = mountHighlights({ highlights: [
            { title: "Lascaux IV", description: "De replica van de grot.", category: "cave", icon: "Cave" },
            { title: "Sarlat", description: null, category: null, icon: null },
        ] });

        expect(wrapper.get("#trip-highlights-heading").text()).toBe("Wat je er kunt ontdekken");
        expect(wrapper.findAll("h3").map((title) => title.text())).toEqual(["Lascaux IV", "Sarlat"]);
        expect(wrapper.findAll("li")[0].get("p").text()).toBe("De replica van de grot.");
        expect(wrapper.findAll("li")[1].find("p").exists()).toBe(false);
    });

    it("shows the others behind a button that counts them, and hides them again", async () => {
        const wrapper = mountHighlights();
        const button = wrapper.get('[data-testid="highlights-toggle"]');

        expect(button.text()).toBe("Toon nog 14");
        expect(button.attributes("aria-expanded")).toBe("false");
        expect(wrapper.get(`#${button.attributes("aria-controls")}`).findAll("li")).toHaveLength(20);

        await button.trigger("click");
        expect(shownTitles(wrapper)).toHaveLength(20);
        expect(button.text()).toBe("Toon minder");
        expect(button.attributes("aria-expanded")).toBe("true");

        await button.trigger("click");
        expect(shownTitles(wrapper)).toHaveLength(6);
        expect(button.text()).toBe("Toon nog 14");
    });

    it("shows the default heading when the trip has none of its own", () => {
        expect(mountHighlights({ heading: null }).get("#trip-highlights-heading").text()).toBe("Wat je er kunt ontdekken");
    });

    it("shows every highlight and no button with six highlights or fewer", () => {
        const three = mountHighlights({ highlights: highlightList(3) });
        expect(shownTitles(three)).toHaveLength(3);
        expect(three.find('[data-testid="highlights-toggle"]').exists()).toBe(false);

        expect(mountHighlights({ highlights: highlightList(6) }).find('[data-testid="highlights-toggle"]').exists()).toBe(false);
        expect(mountHighlights({ highlights: highlightList(7) }).get('[data-testid="highlights-toggle"]').text()).toBe("Toon nog 1");
    });

    it("takes the number shown at first from a prop", () => {
        const wrapper = mountHighlights({ initialCount: 4 });

        expect(shownTitles(wrapper)).toHaveLength(4);
        expect(wrapper.get('[data-testid="highlights-toggle"]').text()).toBe("Toon nog 16");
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
