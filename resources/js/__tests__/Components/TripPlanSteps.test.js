import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripPlanSteps from "@/Components/Organisms/TripPlanSteps.vue";

const mountCard = (props = {}) => mount(TripPlanSteps, {
    props,
    global: { stubs: { BaseCard: { template: "<section><slot /></section>" }, Button: { template: "<button><slot /></button>" } } },
});

describe("TripPlanSteps", () => {
    it("tells in three steps how a request for an individual trip goes, and what the price holds", () => {
        const wrapper = mountCard();

        expect(wrapper.findAll("ol li")).toHaveLength(3);
        expect(wrapper.text()).toContain("Ik neem contact met je op en stuur je een persoonlijk reisvoorstel");
        expect(wrapper.text()).toContain("De getoonde prijs is een richtprijs per persoon");
    });

    it("tells in three steps how a request for a group trip goes and what the price holds", () => {
        const wrapper = mountCard({ isGroupTrip: true });
        const text = wrapper.text();

        expect(wrapper.findAll("ol li")).toHaveLength(3);
        expect(text).toContain("Ik neem contact met je op en bevestig je plek");
        expect(text).not.toContain("persoonlijk reisvoorstel");
        expect(wrapper.find('[data-testid="group-prices"]').text()).toContain("garantie- en calamiteitenfonds");
    });

    it("puts the request button after the steps", () => {
        const html = mountCard().html();

        expect(html.indexOf("</ol>")).toBeLessThan(html.indexOf("Vraag een voorstel aan"));
    });

    it("opens the request form of an individual trip", async () => {
        const wrapper = mountCard();

        expect(wrapper.text()).toContain("Vraag een voorstel aan");
        await wrapper.find("button").trigger("click");

        expect(wrapper.emitted("request")).toHaveLength(1);
        expect(wrapper.emitted("chooseDeparture")).toBeUndefined();
    });

    it("takes a group trip to its departures instead of the request form", async () => {
        const wrapper = mountCard({ isGroupTrip: true });
        const link = wrapper.find('[data-testid="choose-departure"]');

        expect(link.text()).toBe("Kies een vertrekdatum");
        expect(link.attributes("href")).toBe("#departure-dates");
        await link.trigger("click");

        expect(wrapper.emitted("chooseDeparture")).toHaveLength(1);
        expect(wrapper.emitted("request")).toBeUndefined();
    });
});
