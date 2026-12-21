import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import AdminItineraryItem from "@/Components/Organisms/AdminItineraryItem.vue";

const itinerary = { id: 1, type: "stay", day_from: 4, day_to: 5, title: "Twee dagen extra in Verona", description: "Rondkijken in de stad.", accommodation: null, remark: null, image: null };

const mountItem = (props) => mount(AdminItineraryItem, { props: { itinerary, ...props } });

describe("AdminItineraryItem", () => {
    it("marks an optional day next to its day number", () => {
        const wrapper = mountItem({ itinerary: { ...itinerary, type: "optional" } });
        const dayLabel = wrapper.get("span.tabular-nums").element.parentElement;

        expect(dayLabel.textContent).toContain("Dag 4-5");
        expect(dayLabel.textContent).toContain("Optioneel");
    });

    it("does not mark any other day", () => {
        expect(mountItem().text()).not.toContain("Optioneel");
    });
});
