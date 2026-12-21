import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import TripSectionNav from "@/Components/Organisms/TripSectionNav.vue";
import { useHeaderVisibility } from "@/Composables/useHeaderVisibility.js";

// Stands in for the browser's IntersectionObserver, so a test decides which section is in view
class MockIntersectionObserver {
    static instances = [];

    constructor(callback, options) {
        this.callback = callback;
        this.options = options;
        this.observe = vi.fn();
        this.disconnect = vi.fn();
        MockIntersectionObserver.instances.push(this);
    }

    enter(id) {
        this.callback([{ target: document.getElementById(id), isIntersecting: true }]);
    }

    leave(id) {
        this.callback([{ target: document.getElementById(id), isIntersecting: false }]);
    }
}

const observer = () => MockIntersectionObserver.instances[0];

let originalIntersectionObserver;
let wrapper;

// Puts sections with these ids in the document, then mounts the menu
const mountWithSections = (ids) => {
    document.body.innerHTML = ids.map((id) => `<section id="${id}"></section>`).join("");
    wrapper = mount(TripSectionNav, { attachTo: document.body });
    return nextTick();
};

const links = () => wrapper.findAll("a");

describe("TripSectionNav", () => {
    beforeEach(() => {
        MockIntersectionObserver.instances = [];
        originalIntersectionObserver = window.IntersectionObserver;
        window.IntersectionObserver = MockIntersectionObserver;
    });

    afterEach(() => {
        wrapper?.unmount();
        document.body.innerHTML = "";
        window.IntersectionObserver = originalIntersectionObserver;
    });

    it("fades the edges of the bar while there is more that way", async () => {
        await mountWithSections(["dag-tot-dag", "over-deze-reis", "veelgestelde-vragen"]);
        await nextTick();
        const bar = wrapper.get("ul");
        const fade = (side) => wrapper.get(`[data-testid="section-nav-fade-${side}"]`).classes();
        Object.defineProperty(bar.element, "clientWidth", { configurable: true, value: 300 });
        Object.defineProperty(bar.element, "scrollWidth", { configurable: true, value: 500 });

        bar.element.scrollLeft = 0;
        await bar.trigger("scroll");
        expect(fade("left")).toContain("opacity-0");
        expect(fade("right")).toContain("opacity-100");

        bar.element.scrollLeft = 100;
        await bar.trigger("scroll");
        expect(fade("left")).toContain("opacity-100");
        expect(fade("right")).toContain("opacity-100");

        bar.element.scrollLeft = 200;
        await bar.trigger("scroll");
        expect(fade("left")).toContain("opacity-100");
        expect(fade("right")).toContain("opacity-0");
    });

    it("links only to the sections on the page, in page order, in a labelled nav", async () => {
        await mountWithSections(["veelgestelde-vragen", "over-deze-reis", "ontdekken", "dag-tot-dag"]);

        expect(wrapper.get("nav").attributes("aria-label")).toBe("Op deze pagina");
        expect(links().map((link) => [link.text(), link.attributes("href")])).toEqual([
            ["Dag tot dag", "#dag-tot-dag"],
            ["Ontdekken", "#ontdekken"],
            ["Over deze reis", "#over-deze-reis"],
            ["Veelgestelde vragen", "#veelgestelde-vragen"],
        ]);
    });

    it("renders nothing without any of the sections", async () => {
        await mountWithSections(["iets-anders"]);

        expect(wrapper.find("nav").exists()).toBe(false);
    });

    it("observes every linked section with one observer", async () => {
        await mountWithSections(["over-deze-reis", "dag-tot-dag"]);

        expect(MockIntersectionObserver.instances).toHaveLength(1);
        expect(observer().observe).toHaveBeenCalledTimes(2);
        expect(observer().options.rootMargin).toMatch(/^-\d+(\.\d+)?px 0px -50% 0px$/);
    });

    it("marks the first section in view as the current one", async () => {
        await mountWithSections(["over-deze-reis", "dag-tot-dag", "veelgestelde-vragen"]);
        const current = () => links().filter((link) => link.attributes("aria-current") === "true").map((link) => link.text());

        expect(current()).toEqual([]);

        observer().enter("veelgestelde-vragen");
        observer().enter("dag-tot-dag");
        await nextTick();
        expect(current()).toEqual(["Dag tot dag"]);

        observer().leave("dag-tot-dag");
        await nextTick();
        expect(current()).toEqual(["Veelgestelde vragen"]);
    });

    it("jumps to the section, puts its hash in the address bar and moves the focus to it", async () => {
        await mountWithSections(["over-deze-reis", "dag-tot-dag"]);
        const section = document.getElementById("dag-tot-dag");
        section.scrollIntoView = vi.fn();

        await wrapper.get('a[href="#dag-tot-dag"]').trigger("click");

        expect(section.scrollIntoView).toHaveBeenCalledWith(expect.objectContaining({ block: "start" }));
        expect(window.location.hash).toBe("#dag-tot-dag");
        expect(section.getAttribute("tabindex")).toBe("-1");
        expect(document.activeElement).toBe(section);
    });

    describe("on a phone, where the site header gives way on the way down", () => {
        beforeEach(() => {
            vi.spyOn(window, "matchMedia").mockImplementation(() => ({ matches: false }));
        });

        afterEach(() => {
            useHeaderVisibility().showHeader();
            vi.restoreAllMocks();
        });

        // Mounts the menu with one section and puts that section at top in the window
        const jumpToSectionAt = async (top) => {
            await mountWithSections(["dag-tot-dag"]);
            const section = document.getElementById("dag-tot-dag");
            section.scrollIntoView = vi.fn(() => {
                // The scroll margin is read when the jump starts: the header has to be moved by then
                section.headerHiddenAtJump = document.documentElement.hasAttribute("data-header-hidden");
            });
            section.getBoundingClientRect = () => ({ top });
            await wrapper.get('a[href="#dag-tot-dag"]').trigger("click");
            return section;
        };

        it("moves the header out of view before a jump down", async () => {
            const section = await jumpToSectionAt(800);

            expect(section.headerHiddenAtJump).toBe(true);
            expect(useHeaderVisibility().hidden.value).toBe(true);
        });

        it("brings the header back before a jump up", async () => {
            useHeaderVisibility().hideHeader();

            const section = await jumpToSectionAt(-800);

            expect(section.headerHiddenAtJump).toBe(false);
            expect(useHeaderVisibility().hidden.value).toBe(false);
        });
    });

    it("disconnects the observer when it unmounts", async () => {
        await mountWithSections(["over-deze-reis"]);

        wrapper.unmount();
        wrapper = null;

        expect(observer().disconnect).toHaveBeenCalled();
    });
});
