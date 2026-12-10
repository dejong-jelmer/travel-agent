import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";

import ResponsiveImage from "@/Components/Atoms/ResponsiveImage.vue";
import PageHero from "@/Components/Organisms/PageHero.vue";

const image = {
    sources: [{ url: "/verona-640.webp", width: 640 }, { url: "/verona-1280.webp", width: 1280 }],
    fallback_source: { url: "/verona.jpg", width: 1200, height: 900 },
};

describe("ResponsiveImage", () => {
    it("loads lazily and decodes off the main thread by default", () => {
        const img = mount(ResponsiveImage, { props: { image, sizes: "100vw", alt: "Verona" } }).get("img");

        expect(img.attributes("loading")).toBe("lazy");
        expect(img.attributes("decoding")).toBe("async");
        expect(img.attributes("width")).toBe("1200");
        expect(img.attributes("height")).toBe("900");
    });

    it("loads eagerly when asked, without async decoding", () => {
        const img = mount(ResponsiveImage, { props: { image, sizes: "100vw", alt: "Verona", loading: "eager" } }).get("img");

        expect(img.attributes("loading")).toBe("eager");
        expect(img.attributes("decoding")).toBeUndefined();
    });
});

describe("PageHero", () => {
    it("loads its responsive image eagerly with high priority, as the LCP element", () => {
        const img = mount(PageHero, {
            props: { responsiveImage: image, sizes: "100vw", alt: "Verona", title: "Verona" },
            global: { components: { ResponsiveImage } },
        }).get("img");

        expect(img.attributes("loading")).toBe("eager");
        expect(img.attributes("fetchpriority")).toBe("high");
    });
});
