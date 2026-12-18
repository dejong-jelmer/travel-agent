import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripStorySection from "@/Components/Organisms/TripStorySection.vue";

const section = { key: "de-stad", title: "De stad", html: "<p>Over de stad.</p>" };

const image = { id: 7, public_url: "/storage/images/verona.jpg", width: 1600, height: 1000, sources: [], fallback_source: null };

const mountSection = (props = {}) => mount(TripStorySection, {
    props: { section, ...props },
    global: {
        stubs: {
            BaseCard: { template: "<section><slot /></section>" },
            ResponsiveImage: { props: ["image", "alt", "sizes"], template: '<img :alt="alt">' },
        },
        directives: { reveal: {} },
    },
});

describe("TripStorySection", () => {
    it("asks to open the photo in the lightbox when it is clicked, zooming from its button", async () => {
        const wrapper = mountSection({ image, imageAlt: "Foto 1 van Verona" });

        const button = wrapper.get("button");
        expect(button.attributes("aria-haspopup")).toBe("dialog");
        expect(button.get("img").attributes("alt")).toBe("Foto 1 van Verona");
        await button.trigger("click");

        expect(wrapper.emitted("open-image")).toEqual([[button.element]]);
    });

    it("shows no photo button without a photo", () => {
        expect(mountSection().find("button").exists()).toBe(false);
    });
});
