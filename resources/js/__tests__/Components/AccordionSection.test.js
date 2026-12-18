import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import AccordionSection from "@/Components/Molecules/AccordionSection.vue";

const mountSection = (props = {}) => mount(AccordionSection, {
    props: { title: "Reis & verblijf", ...props },
    slots: { default: "<p>Je reist met de trein.</p>" },
});

describe("AccordionSection", () => {
    it("heads the section with a button in a heading that controls the panel", () => {
        const wrapper = mountSection();
        const button = wrapper.find("h2 > button");
        const panel = wrapper.find('[role="region"]');

        expect(button.text()).toBe("Reis & verblijf");
        expect(button.attributes("type")).toBe("button");
        expect(button.attributes("aria-controls")).toBe(panel.attributes("id"));
        expect(panel.attributes("aria-labelledby")).toBe(button.attributes("id"));
        expect(panel.text()).toContain("Je reist met de trein.");
    });

    it("starts closed, with the panel hidden", () => {
        const wrapper = mountSection();

        expect(wrapper.find("button").attributes("aria-expanded")).toBe("false");
        expect(wrapper.find('[role="region"]').classes()).toContain("invisible");
    });

    it("starts open when asked to", () => {
        const wrapper = mountSection({ defaultOpen: true });

        expect(wrapper.find("button").attributes("aria-expanded")).toBe("true");
        expect(wrapper.find('[role="region"]').classes()).not.toContain("invisible");
    });

    it("opens and closes on a click of its button", async () => {
        const wrapper = mountSection();
        const button = wrapper.find("button");

        await button.trigger("click");
        expect(button.attributes("aria-expanded")).toBe("true");
        expect(wrapper.find('[role="region"]').classes()).toContain("visible");

        await button.trigger("click");
        expect(button.attributes("aria-expanded")).toBe("false");
    });

    it("keeps its own state, so several sections can be open at once", async () => {
        const wrapper = mount({
            components: { AccordionSection },
            template: `<div>
                <AccordionSection title="Over deze reis" default-open>Over</AccordionSection>
                <AccordionSection title="Wat is inbegrepen">Inbegrepen</AccordionSection>
            </div>`,
        });
        const [first, second] = wrapper.findAll("h2 > button");

        await second.trigger("click");

        expect(first.attributes("aria-expanded")).toBe("true");
        expect(second.attributes("aria-expanded")).toBe("true");
        expect(first.attributes("aria-controls")).not.toBe(second.attributes("aria-controls"));
    });
});
