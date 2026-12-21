import { describe, it, expect, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import TripSidebar from "@/Components/Organisms/TripSidebar.vue";

let wrapper = null;

// Mounted in the document next to other page content, which the open panel makes inert
const mountSidebar = ({ withBlocks = true } = {}) => {
    const page = document.createElement("main");
    page.id = "page";
    page.innerHTML = '<a href="#">Elders op de pagina</a>';
    const container = document.createElement("div");
    document.body.replaceChildren(page, container);

    wrapper = mount(TripSidebar, {
        slots: {
            summary: '<p data-testid="facts">Prijs €995,- richtprijs p.p.</p>',
            cta: '<button type="button" data-testid="cta">Vraag een voorstel aan</button>',
            ...(withBlocks ? { default: "<p>Over deze reis</p>" } : {}),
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
    it("shows the summary, the request button and the blocks it is given", () => {
        mountSidebar();

        expect(wrapper.find('[data-testid="cta"]').exists()).toBe(true);
        expect(summary().find('[data-testid="facts"]').exists()).toBe(true);
        expect(sections().text()).toContain("Over deze reis");
    });

    it("leaves the blocks area out without blocks, and the grip controls only the summary", () => {
        mountSidebar({ withBlocks: false });

        expect(sections().exists()).toBe(false);
        expect(grip().attributes("aria-controls")).toBe(summary().attributes("id"));
    });

    it("keeps the panel collapsed at first, with the summary and the blocks folded away under the grip", () => {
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

    describe("pulled down by a finger while open", () => {
        const panel = () => wrapper.find('[data-testid="sidebar-panel"]');
        const offset = () => panel().element.style.transform;

        // A finger that touches the target at y 300 and moves through the given points, stepMs apart; returns the last
        // move, so a test can see whether it was claimed, and its time
        // Dispatches a touch event at a given time, with the touches as plain points
        const touchEvent = (target, type, time, touches) => {
            const event = new Event(type, { bubbles: true, cancelable: true });
            Object.defineProperty(event, "timeStamp", { value: time });
            Object.defineProperty(event, "touches", { value: touches });
            target.element.dispatchEvent(event);
            return event;
        };

        const pull = async (target, points, { stepMs = 16, x = 100 } = {}) => {
            let time = 1000;
            touchEvent(target, "touchstart", time, [{ clientX: 100, clientY: 300 }]);
            let move;
            for (const y of points) {
                time += stepMs;
                move = touchEvent(target, "touchmove", time, [{ clientX: x, clientY: y }]);
            }
            await wrapper.vm.$nextTick();
            return { move, time };
        };
        const release = async (target, time, type = "touchend") => {
            touchEvent(target, type, time, []);
            await wrapper.vm.$nextTick();
        };

        const open = async () => {
            mountSidebar();
            await grip().trigger("click");
        };

        it("follows the finger, and slides back when let go after a short slow pull", async () => {
            await open();

            const { move, time } = await pull(summary(), [310, 340, 360], { stepMs: 200 });
            expect(move.defaultPrevented).toBe(true);
            expect(offset()).toBe("translateY(60px)");

            await release(summary(), time + 200);
            expect(isOpen()).toBe(true);
            expect(offset()).toBe("");
        });

        it("closes once pulled down far enough", async () => {
            await open();

            const { time } = await pull(summary(), [350, 420], { stepMs: 300 });
            await release(summary(), time + 300);

            expect(isOpen()).toBe(false);
            expect(document.getElementById("page").inert).toBe(false);
        });

        it("closes on a short flick down", async () => {
            await open();

            const { time } = await pull(summary(), [320, 350]);
            await release(summary(), time + 10);

            expect(isOpen()).toBe(false);
        });

        it("slides back when the touch is cancelled", async () => {
            await open();

            const { time } = await pull(summary(), [350, 420]);
            await release(summary(), time, "touchcancel");

            expect(isOpen()).toBe(true);
        });

        it("leaves a swipe up or sideways to the browser", async () => {
            await open();

            expect((await pull(summary(), [280, 200])).move.defaultPrevented).toBe(false);
            expect((await pull(summary(), [310], { x: 160 })).move.defaultPrevented).toBe(false);
            expect(offset()).toBe("");
        });

        it("lets the blocks scroll first, and pulls once they are at the top", async () => {
            await open();
            const scroller = sections().element.firstElementChild;
            const block = sections().find("p");

            scroller.scrollTop = 120;
            expect((await pull(block, [350])).move.defaultPrevented).toBe(false);

            scroller.scrollTop = 0;
            expect((await pull(block, [350])).move.defaultPrevented).toBe(true);
        });

        it("is not a pull while closed", async () => {
            mountSidebar();

            expect((await pull(grip(), [400])).move.defaultPrevented).toBe(false);
        });

        it("does not let the click after a pull on the grip toggle the panel back", async () => {
            await open();

            const { time } = await pull(grip(), [330, 360], { stepMs: 200 });
            await release(grip(), time + 200);
            await grip().trigger("click", { detail: 1 });

            expect(isOpen()).toBe(true);
        });
    });

    it("closes when the request button is used, before the page acts on it", async () => {
        mountSidebar();
        await grip().trigger("click");

        await wrapper.find('[data-testid="cta"]').trigger("click");

        expect(isOpen()).toBe(false);
        expect(document.getElementById("page").inert).toBe(false);
    });
});
