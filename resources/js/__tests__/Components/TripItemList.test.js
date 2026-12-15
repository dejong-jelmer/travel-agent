import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripItemList from "@/Components/Molecules/TripItemList.vue";

const mountList = (props = {}) => mount(TripItemList, {
    props: { heading: "Inbegrepen", items: ["Treinreis", "Hotel"], variant: "included", ...props },
});

describe("TripItemList", () => {
    it("shows the heading as an h3 above a real list with one item per text", () => {
        const wrapper = mountList();

        expect(wrapper.get("h3").text()).toBe("Inbegrepen");
        expect(wrapper.get("ul").attributes("role")).toBe("list");
        expect(wrapper.findAll("li").map((item) => item.text())).toEqual(["Treinreis", "Hotel"]);
    });

    it("gives each item a decorative icon", () => {
        const icons = mountList().findAll("li svg");

        expect(icons).toHaveLength(2);
        icons.forEach((icon) => expect(icon.attributes("aria-hidden")).toBe("true"));
    });

    it("renders nothing without items", () => {
        expect(mountList({ items: [] }).find("div").exists()).toBe(false);
    });

    it.each([
        ["included", "shadow-[0_6px_22px_rgba(30,45,61,0.08)]", "lucide-check"],
        ["excluded", "bg-brand-secondary", "lucide-x"],
        ["optional", "border-brand-accent", "lucide-plus"],
    ])("styles the %s card and icon", (variant, cardClass, iconClass) => {
        const wrapper = mountList({ variant });

        expect(wrapper.get("div").classes()).toContain(cardClass);
        expect(wrapper.get("li svg").classes()).toContain(iconClass);
    });
});
