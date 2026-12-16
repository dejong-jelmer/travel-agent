import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripFitPoints from "@/Components/Organisms/TripFitPoints.vue";

const block = {
    fits: ["Je reist graag in je eigen tempo", "Je loopt graag"],
    doesNotFit: ["Je wilt snel ter plaatse zijn"],
    closingLine: "Twijfel je nog? Vraag het gerust.",
};

const mountBlock = (props = block) => mount(TripFitPoints, { props });

const cards = (wrapper) => wrapper.findAll(".flex-wrap > div");

describe("TripFitPoints", () => {
    it("names the section with the eyebrow and shows both cards with their points as lists", () => {
        const wrapper = mountBlock();

        expect(wrapper.get("section").attributes("aria-labelledby")).toBe("trip-fit-heading");
        expect(wrapper.get("#trip-fit-heading").text()).toBe("Past deze reis bij je?");
        expect(cards(wrapper).map((card) => card.get("h3").text())).toEqual(["Wel, als je", "Minder, als je"]);
        expect(cards(wrapper)[0].findAll("ul > li").map((li) => li.text())).toEqual(block.fits);
        expect(cards(wrapper)[1].findAll("ul > li").map((li) => li.text())).toEqual(block.doesNotFit);
    });

    it("gives the points amber discs that hang outside the text", () => {
        for (const card of cards(mountBlock())) {
            expect(card.get("ul").classes()).toEqual(expect.arrayContaining(["list-disc", "list-outside", "marker:text-brand-accent"]));
        }
    });

    it("puts the fits card on the teal tint and the other on sand, both 280px flexible", () => {
        const [fits, doesNotFit] = cards(mountBlock());

        expect(fits.classes()).toEqual(expect.arrayContaining(["bg-brand-primary/10", "flex-[1_1_280px]"]));
        expect(doesNotFit.classes()).toEqual(expect.arrayContaining(["bg-brand-secondary", "flex-[1_1_280px]"]));
    });

    it("shows the closing line below the cards", () => {
        expect(mountBlock().get("section > p:last-child").text()).toBe(block.closingLine);
    });

    it("shows only the card that has points when the other list is empty", () => {
        const wrapper = mountBlock({ ...block, doesNotFit: [] });

        expect(cards(wrapper).map((card) => card.get("h3").text())).toEqual(["Wel, als je"]);
    });

    it("shows the default closing line when the trip has none of its own", () => {
        const wrapper = mountBlock({ ...block, closingLine: null });

        expect(wrapper.get("section > p:last-child").text()).toBe("Twijfel je? Stel een vraag, dan zeg ik eerlijk of het past.");
    });

    it("renders nothing without any point", () => {
        const wrapper = mountBlock({ fits: [], doesNotFit: [], closingLine: block.closingLine });

        expect(wrapper.find("section").exists()).toBe(false);
    });

    it("renders nothing when the block is switched off and no props arrive", () => {
        expect(mount(TripFitPoints).find("section").exists()).toBe(false);
    });
});
