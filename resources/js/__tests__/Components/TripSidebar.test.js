import { describe, it, expect, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import TripSidebar from "@/Components/Organisms/TripSidebar.vue";

let wrapper = null;

// Mounted in the document next to other page content, which the open panel makes inert
const mountSidebar = () => {
    const page = document.createElement("main");
    page.id = "page";
    page.innerHTML = '<a href="#">Elders op de pagina</a>';
    const container = document.createElement("div");
    document.body.replaceChildren(page, container);

    wrapper = mount(TripSidebar, {
        props: { price: "Richtprijs €995,- p.p.", details: "Dordogne, Frankrijk · 6 dagen" },
        slots: {
            cta: '<button type="button" data-testid="cta">Vraag voorstel aan</button>',
            default: "<p>Over deze reis</p>",
        },
        attachTo: container,
    });

    return wrapper;
};

const grip = () => wrapper.find('[data-testid="sidebar-grip"]');
const summary = () => wrapper.find('[data-testid="sidebar-summary"]');
const sections = () => wrapper.find('[data-testid="sidebar-sections"]');
const isOpen = () => grip().attributes("aria-expanded") === "true";

afterEach(() => {
    wrapper?.unmount();
    wrapper = null;
    document.documentElement.className = "";
});

describe("TripSidebar", () => {
    it("shows the price, the details, the request button and the blocks it is given", () => {
        mountSidebar();

        expect(wrapper.text()).toContain("Richtprijs €995,- p.p.");
        expect(wrapper.text()).toContain("Dordogne, Frankrijk · 6 dagen");
        expect(wrapper.find('[data-testid="cta"]').exists()).toBe(true);
        expect(sections().text()).toContain("Over deze reis");
    });

    it("keeps the panel collapsed at first, with the price and the blocks folded away under the grip", () => {
        mountSidebar();

        expect(isOpen()).toBe(false);
        expect(grip().attributes("aria-controls")).toBe(`${summary().attributes("id")} ${sections().attributes("id")}`);
        expect(summary().classes()).toContain("invisible");
        expect(sections().classes()).toContain("invisible");
        expect(wrapper.find('[data-testid="sidebar-overlay"]').exists()).toBe(false);
    });

    it("opens on a tap of the grip, with an overlay and the rest of the page inert", async () => {
        mountSidebar();

        await grip().trigger("click");

        expect(isOpen()).toBe(true);
        expect(summary().classes()).toContain("visible");
        expect(sections().classes()).toContain("visible");
        expect(wrapper.find('[data-testid="sidebar-overlay"]').exists()).toBe(true);
        expect(document.getElementById("page").inert).toBe(true);
        expect(document.documentElement.classList.contains("overflow-hidden")).toBe(true);
    });

    it("closes on a tap of the overlay and gives the page back", async () => {
        mountSidebar();
        await grip().trigger("click");

        await wrapper.find('[data-testid="sidebar-overlay"]').trigger("click");

        expect(isOpen()).toBe(false);
        expect(document.getElementById("page").inert).toBe(false);
        expect(document.documentElement.classList.contains("overflow-hidden")).toBe(false);
    });

    it("closes on Escape and returns the focus to the grip", async () => {
        mountSidebar();
        await grip().trigger("click");

        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await wrapper.vm.$nextTick();

        expect(isOpen()).toBe(false);
        expect(document.activeElement).toBe(grip().element);
    });

    it("opens on a drag upward and closes on a drag downward", async () => {
        mountSidebar();

        await grip().trigger("pointerdown", { clientY: 600 });
        await grip().trigger("pointerup", { clientY: 500 });
        // The click that follows the drag does not toggle the panel back
        await grip().trigger("click", { detail: 1 });
        expect(isOpen()).toBe(true);

        await grip().trigger("pointerdown", { clientY: 200 });
        await grip().trigger("pointerup", { clientY: 300 });
        expect(isOpen()).toBe(false);
    });

    it("fades the bottom edge of the blocks while there is more below", async () => {
        mountSidebar();
        const area = sections().element.firstElementChild;
        const fade = () => wrapper.find('[data-testid="sidebar-fade"]').classes();
        Object.defineProperty(area, "clientHeight", { configurable: true, value: 400 });
        Object.defineProperty(area, "scrollHeight", { configurable: true, value: 900 });

        area.scrollTop = 0;
        await sections().find("div").trigger("scroll");
        expect(fade()).toContain("opacity-100");

        area.scrollTop = 500;
        await sections().find("div").trigger("scroll");
        expect(fade()).toContain("opacity-0");
    });

    it("closes when the request button is used, before the page acts on it", async () => {
        mountSidebar();
        await grip().trigger("click");

        await wrapper.find('[data-testid="cta"]').trigger("click");

        expect(isOpen()).toBe(false);
        expect(document.getElementById("page").inert).toBe(false);
    });
});
