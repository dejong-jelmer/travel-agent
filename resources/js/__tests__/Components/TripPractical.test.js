import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripPractical from "@/Components/Organisms/TripPractical.vue";

const facts = [
    { label: "Taal en tijd", value: "Italiaans, en even laat als thuis." },
    { label: "Betalen", value: "Met de euro." },
    { label: "Stopcontact", value: "Type C, F en L." },
];

const mountBlock = (props = {}) => mount(TripPractical, { props: { name: "Italië", facts, ...props }, global: { directives: { reveal: {} } } });

describe("TripPractical", () => {
    it("names the block with an amber eyebrow in capitals", () => {
        const wrapper = mountBlock();
        const eyebrow = wrapper.get("p");

        expect(eyebrow.text()).toBe("Praktisch in Italië");
        expect(eyebrow.classes()).toEqual(expect.arrayContaining(["uppercase", "text-[13px]", "font-semibold", "tracking-[0.14em]", "text-brand-accent"]));
        expect(wrapper.get("section").attributes("aria-labelledby")).toBe(eyebrow.attributes("id"));
    });

    it("lists each fact with its label above its value, in their order", () => {
        const wrapper = mountBlock();

        expect(wrapper.findAll("dt").map(dt => dt.text())).toEqual(["Taal en tijd", "Betalen", "Stopcontact"]);
        expect(wrapper.findAll("dd").map(dd => dd.text())).toEqual(facts.map(fact => fact.value));
        expect(wrapper.get("dt").classes()).toEqual(expect.arrayContaining(["font-medium", "text-brand-text"]));
        expect(wrapper.get("dd").classes()).toEqual(expect.arrayContaining(["text-[15px]", "leading-[1.75]"]));
    });

    it("wraps the facts: one per row on phones, two from 480px, growing from 200px from laptop", () => {
        const item = mountBlock().get("dl > div");

        expect(item.classes()).toEqual(["flex-[1_1_100%]", "min-[480px]:flex-[0_1_calc(50%-12px)]", "laptop:flex-[1_1_200px]"]);
    });

    it("leaves the link out without a published page", () => {
        expect(mountBlock().find("a").exists()).toBe(false);
    });

    it("links to the published page of the destination", () => {
        const link = mountBlock({ pageUrl: "/bestemmingen/italie" }).get("a");

        expect(link.attributes("href")).toBe("/bestemmingen/italie");
        expect(link.text()).toBe("Lees meer over reizen in Italië");
        expect(link.classes()).toEqual(expect.arrayContaining(["text-[15px]", "font-semibold", "text-brand-primary"]));
    });
});
