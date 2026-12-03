import { describe, it, expect, vi } from "vitest";
import { mount } from "@vue/test-utils";
import { defineComponent } from "vue";

const page = { url: "/", props: {} };
vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));
vi.mock("vue-toastification", () => ({ useToast: () => ({ success: vi.fn() }) }));
vi.mock("@/fetchApi", () => ({ fetchApi: vi.fn() }));

import { useContactForm } from "@/Composables/useContactForm.js";

// The message the form starts with on a page with the given url and trip
const initialMessage = (url, trip = null) => {
    page.url = url;
    page.props = trip ? { trip } : {};
    let form;
    mount(defineComponent({
        setup() {
            ({ form } = useContactForm());

            return () => null;
        },
    }));

    return form.text;
};

describe("useContactForm", () => {
    const trip = { slug: "met-de-nachttrein-naar-verona", name: "Met de nachttrein naar Verona" };

    it("starts the message with the name of the trip the page links from", () => {
        expect(initialMessage("/reizen/met-de-nachttrein-naar-verona?reis=met-de-nachttrein-naar-verona", trip))
            .toBe("Ik heb interesse in de reis Met de nachttrein naar Verona:");
    });

    it("keeps a slug that is not the trip on the page as it is", () => {
        expect(initialMessage("/?reis=een-andere-reis", trip)).toBe("Ik heb interesse in de reis een-andere-reis:");
        expect(initialMessage("/?reis=een-andere-reis")).toBe("Ik heb interesse in de reis een-andere-reis:");
    });

    it("starts empty without a trip in the url", () => {
        expect(initialMessage("/reizen/met-de-nachttrein-naar-verona", trip)).toBe("");
    });
});
