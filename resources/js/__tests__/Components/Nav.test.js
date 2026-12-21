import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import Nav from "@/Components/Organisms/Nav.vue";
import MobileMenu from "@/Components/Molecules/MobileMenu.vue";
import { useHeaderVisibility } from "@/Composables/useHeaderVisibility.js";

// Answers the width query of the header as a phone or a wider screen would
const useScreen = ({ phone }) => {
    vi.spyOn(window, "matchMedia").mockImplementation((query) => ({
        matches: query === "(min-width: 600px)" ? !phone : false,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
};

const NAV_HEIGHT = 65;

let wrapper;

const mountNav = () => {
    wrapper = mount(Nav, {
        attachTo: document.body,
        global: {
            components: { MobileMenu },
            mocks: { route: global.route },
            stubs: { Link: { template: "<a><slot /></a>" }, Logo: true, LogoWhite: true, NavLink: true,
                NavDropdown: true, MessageMenu: true },
        },
    });
    Object.defineProperty(wrapper.get("nav").element, "offsetHeight", { configurable: true, value: NAV_HEIGHT });
};

// Scrolls the window to y and lets the nav handle it
const setScrollY = (y) => Object.defineProperty(window, "scrollY", { configurable: true, value: y });

const scrollTo = async (y) => {
    setScrollY(y);
    window.dispatchEvent(new Event("scroll"));
    await nextTick();
};

const isHidden = () => wrapper.get("nav").classes().includes("-translate-y-full");

describe("Nav", () => {
    beforeEach(() => {
        global.route = vi.fn((name) => `https://example.com/${name}`);
        setScrollY(0);
        useScreen({ phone: true });
    });

    afterEach(() => {
        wrapper?.unmount();
        wrapper = null;
        vi.restoreAllMocks();
    });

    it("slides out of view on a phone while scrolling down and comes back on the way up", async () => {
        mountNav();

        await scrollTo(400);
        expect(isHidden()).toBe(true);
        expect(document.documentElement.hasAttribute("data-header-hidden")).toBe(true);

        await scrollTo(380);
        expect(isHidden()).toBe(false);
        expect(document.documentElement.hasAttribute("data-header-hidden")).toBe(false);
    });

    it("stays while near the top of the page", async () => {
        mountNav();

        await scrollTo(NAV_HEIGHT - 10);

        expect(isHidden()).toBe(false);
    });

    it("ignores moves of a few pixels", async () => {
        mountNav();
        await scrollTo(400);

        await scrollTo(395);

        expect(isHidden()).toBe(true);
    });

    it("stays from tablet up", async () => {
        useScreen({ phone: false });
        mountNav();

        await scrollTo(400);

        expect(isHidden()).toBe(false);
        expect(document.documentElement.hasAttribute("data-header-hidden")).toBe(false);
    });

    it("stays while the mobile menu is open", async () => {
        mountNav();
        await wrapper.get('button[aria-controls="mobile-menu"]').trigger("click");

        await scrollTo(400);

        expect(isHidden()).toBe(false);
    });

    it("comes back when it takes the focus", async () => {
        mountNav();
        await scrollTo(400);

        await wrapper.get('button[aria-controls="mobile-menu"]').trigger("focusin");

        expect(isHidden()).toBe(false);
    });

    it("leaves the header in view when it unmounts", async () => {
        mountNav();
        await scrollTo(400);

        wrapper.unmount();
        wrapper = null;

        expect(useHeaderVisibility().hidden.value).toBe(false);
        expect(document.documentElement.hasAttribute("data-header-hidden")).toBe(false);
    });
});
