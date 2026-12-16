import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import { Castle, MapPin } from "@lucide/vue";
import HighlightIcon from "@/Components/Atoms/HighlightIcon.vue";

describe("HighlightIcon", () => {
    it("renders the icon of the name", () => {
        expect(mount(HighlightIcon, { props: { icon: "Castle" } }).findComponent(Castle).exists()).toBe(true);
    });

    it("falls back to the neutral map pin for an unknown or missing name", () => {
        for (const icon of ["Colosseum", null, ""]) {
            expect(mount(HighlightIcon, { props: { icon } }).findComponent(MapPin).exists()).toBe(true);
        }
    });
});
