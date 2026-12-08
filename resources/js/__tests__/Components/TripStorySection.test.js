import { describe, it, expect, vi } from "vitest";
import { mount } from "@vue/test-utils";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { socials: { whatsapp: "https://wa.me/31614995867" } } }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

import TripStorySection from "@/Components/Organisms/TripStorySection.vue";

const mountSection = (props = {}) => mount(TripStorySection, {
    props: { section: { key: "een-stad-in-lagen", title: "Een stad in lagen", html: "<p>Dat is Verona.</p>" }, ...props },
    global: {
        stubs: { BaseCard: { template: "<section><slot /></section>" }, ResponsiveImage: true },
        directives: { reveal: {} },
    },
});

describe("TripStorySection", () => {
    it("signs a guide section below its text, with a question about the trip", async () => {
        const wrapper = mountSection({ guide: true, questionMessage: "Ik heb een vraag over Verona: " });
        const byline = wrapper.get('[data-testid="story-byline"]');

        expect(wrapper.html().indexOf("Dat is Verona.")).toBeLessThan(wrapper.html().indexOf('data-testid="story-byline"'));
        expect(byline.text()).toContain("Jelmer de Jong");
        expect(byline.find("img").attributes("alt")).toBe("");

        const question = byline.get("button[aria-expanded]");
        expect(question.text()).toBe("Stel een vraag");
        await question.trigger("click");
        expect(byline.get('[data-testid="message-whatsapp"]').attributes("href")).toBe(
            "https://wa.me/31614995867?text=" + encodeURIComponent("Ik heb een vraag over Verona: "),
        );
    });

    it("shows no signature on other sections", () => {
        expect(mountSection().find('[data-testid="story-byline"]').exists()).toBe(false);
    });
});
