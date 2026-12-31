import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { flushPromises, mount } from "@vue/test-utils";
import { useLocale } from "@/Composables/useLocale.js";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { locale: "en", locales: ["nl", "en"] } }),
    router: { post: (url, data, { onSuccess }) => onSuccess() },
}));

describe("useLocale", () => {
    beforeEach(() => {
        vi.stubGlobal("route", (name) => name);
        document.documentElement.lang = "en";
    });

    afterEach(() => vi.unstubAllGlobals());

    it("gives the page the language it switches to", async () => {
        let switchLocale;
        mount({
            template: "<div />",
            setup() {
                ({ switchLocale } = useLocale());
            },
        });

        switchLocale("nl");
        await flushPromises();

        expect(document.documentElement.lang).toBe("nl");
    });
});
