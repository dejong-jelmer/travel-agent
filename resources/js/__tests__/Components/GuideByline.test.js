import { describe, it, expect, vi } from "vitest";
import { mount } from "@vue/test-utils";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { socials: { whatsapp: "https://wa.me/31614995867" } } }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

import GuideByline from "@/Components/Molecules/GuideByline.vue";

describe("GuideByline", () => {
    it("shows who tells the story, with a question about the trip", async () => {
        const byline = mount(GuideByline, { props: { questionMessage: "Ik heb een vraag over Verona: " } });

        expect(byline.text()).toContain("Jelmer de Jong");
        expect(byline.text()).toContain("Twijfel je? Stel je vraag, dan zeg ik of het past.");
        expect(byline.find("img").attributes("alt")).toBe("");

        const question = byline.get("button[aria-expanded]");
        expect(question.text()).toBe("Stel een vraag");
        await question.trigger("click");
        expect(byline.get('[data-testid="message-whatsapp"]').attributes("href")).toBe(
            "https://wa.me/31614995867?text=" + encodeURIComponent("Ik heb een vraag over Verona: "),
        );
    });
});
