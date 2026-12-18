import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripJourneySection from "@/Components/Organisms/TripJourneySection.vue";

const section = {
    key: "met-de-nachttrein-naar-verona",
    title: "Met de nachttrein naar Verona",
    html: '<p>Een <strong>nachttrein</strong> en een <a href="https://example.com">dienstregeling</a>.</p>',
};

const image = { id: 7, public_url: "/storage/images/nightjet.jpg", width: 1600, height: 1000, sources: [], fallback_source: null };

const mountSection = (variant, props = {}) => mount(TripJourneySection, {
    props: { section, variant, ...props },
    global: {
        stubs: { ResponsiveImage: { props: ["image", "alt", "sizes"], template: '<img :alt="alt">' } },
        directives: { reveal: {} },
    },
});

describe("TripJourneySection", () => {
    it("shows the eyebrow, the heading and the section's html", () => {
        const wrapper = mountSection("night_train");

        expect(wrapper.get("section").attributes("aria-labelledby")).toBe(wrapper.get("h2").attributes("id"));
        expect(wrapper.get("h2").text()).toBe("Met de nachttrein naar Verona");
        expect(wrapper.find("strong").text()).toBe("nachttrein");
        expect(wrapper.get("a").attributes("href")).toBe("https://example.com");
    });

    it.each([
        ["night_train", "bg-brand-text", "text-white", ["prose-p:text-brand-secondary", "prose-strong:text-brand-secondary", "prose-a:text-brand-link"]],
        ["day_train", "bg-brand-sand", "text-brand-primary", ["prose-p:text-brand-text", "prose-strong:text-brand-text", "prose-a:text-brand-primary"]],
    ])("gives the %s variant its own surface, heading and body colors", (variant, surface, heading, body) => {
        const wrapper = mountSection(variant);

        expect(wrapper.get("section").classes()).toContain(surface);
        expect(wrapper.get("h2").classes()).toContain(heading);
        expect(wrapper.get(".prose").classes()).toEqual(expect.arrayContaining(body));
    });

    it("shows the photo with its alt text, on top while narrow and on the right side by side", () => {
        const wrapper = mountSection("day_train", { image, imageAlt: "Foto 1 van Verona" });

        const photo = wrapper.get("img");
        expect(photo.attributes("alt")).toBe("Foto 1 van Verona");
        // Side by side it covers its whole column, which the text alone gives its height
        expect(photo.classes()).toEqual(expect.arrayContaining(["object-cover", "[@container(min-width:44rem)]:absolute", "[@container(min-width:44rem)]:h-full"]));
        const column = photo.element.parentElement;
        expect(column.classList).toContain("order-first");
        expect(column.classList).toContain("[@container(min-width:44rem)]:order-none");
        expect(column.parentElement.classList).toContain("[@container(min-width:44rem)]:grid");
    });

    it("asks to open the photo in the lightbox when it is clicked, zooming from its button", async () => {
        const wrapper = mountSection("day_train", { image, imageAlt: "Foto 1 van Verona" });

        const button = wrapper.get("button");
        expect(button.attributes("aria-haspopup")).toBe("dialog");
        await button.trigger("click");

        expect(wrapper.emitted("open-image")).toEqual([[button.element]]);
    });

    it("keeps the text in a single column without a photo", () => {
        const wrapper = mountSection("day_train");

        expect(wrapper.find("img").exists()).toBe(false);
        expect(wrapper.get("h2").element.parentElement.parentElement.className).toBe("");
    });

    it("keeps the same spacing and type in both variants", () => {
        const layout = (wrapper) => [
            wrapper.get("section").classes().filter((name) => !name.startsWith("bg-")),
            wrapper.get("p").classes(),
            wrapper.get("h2").classes().filter((name) => !name.startsWith("text-white") && !name.startsWith("text-brand-")),
        ];

        expect(layout(mountSection("night_train"))).toEqual(layout(mountSection("day_train")));
    });
});
