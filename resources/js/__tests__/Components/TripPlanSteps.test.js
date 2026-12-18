import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripPlanSteps from "@/Components/Organisms/TripPlanSteps.vue";
import Button from "@/Components/Atoms/Button.vue";

const mountCard = (props = {}) => mount(TripPlanSteps, {
    props,
    global: { components: { Button }, mocks: { route: (name) => `/${name}` }, stubs: { DefaultLink: { props: ["href"], template: '<a :href="href"><slot /></a>' }, MessageMenu: { props: ["message"], template: '<button type="button" :data-message="message"><slot /></button>' } } },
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

    it("numbers the steps from the list, not in their text", () => {
        const steps = mountCard().findAll("ol li");

        steps.forEach((step) => expect(step.text()).not.toMatch(/^\d/));
    });

    it("shows the trip's own intro line, or the default one without", () => {
        expect(mountCard({ intro: "Verona in je eigen tempo." }).text()).toContain("Verona in je eigen tempo.");
        expect(mountCard().text()).toContain("Ik stem hem af op jouw data en wensen.");
        expect(mountCard({ isGroupTrip: true }).text()).toContain("Kies een vertrek en ik regel de rest.");
    });

    it("puts the request button after the steps and the prices below it", () => {
        const html = mountCard().html();

        expect(html.indexOf("</ol>")).toBeLessThan(html.indexOf("Vraag een voorstel aan"));
        expect(html.indexOf("Vraag een voorstel aan")).toBeLessThan(html.indexOf("Prijzen"));
    });

    it("opens the request form of an individual trip", async () => {
        const wrapper = mountCard();
        const button = wrapper.find('[data-testid="make-request"]');

        expect(button.text()).toBe("Vraag een voorstel aan");
        await button.trigger("click");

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

    it("offers a question first, with the trip's message filled in", () => {
        const wrapper = mountCard({ questionMessage: "Een vraag over Verona: " });
        const ask = wrapper.find('[data-testid="ask-first"]');

        expect(ask.text()).toBe("Stel eerst een vraag");
        expect(ask.attributes("data-message")).toBe("Een vraag over Verona: ");
    });

    it("keeps the prescribed STO Garant notice and opens its link in a new tab", () => {
        const notice = mountCard().find('[data-testid="sto-notice"]');
        const link = notice.find('a[href="https://www.sto-garant.nl/downloads"]');

        expect(notice.find("p").text()).toBe(
            "Dit aanbod valt onder de garantie van STO Garant. U kunt de voorwaarden van deze garantieregeling vinden op de website van STO Garant (www.sto-garant.nl/downloads)"
        );
        expect(link.attributes("target")).toBe("_blank");
        expect(link.attributes("rel")).toContain("noopener");
    });

    it("names the VvKR membership below the guarantee and links to its page", () => {
        const member = mountCard().find('[data-testid="vvkr-member"]');

        expect(member.text()).toContain("Aangesloten bij de VvKR, de Vereniging van Kleinschalige Reisorganisaties.");
        expect(member.find("a").attributes("href")).toBe("/vvkr");
    });
});
