import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import FormFeedback from "@/Components/Atoms/FormFeedback.vue";
import Input from "@/Components/Molecules/Input.vue";
import Label from "@/Components/Atoms/Label.vue";

const UNREADABLE = "Voer een geldig getal in.";

describe("Input", () => {
    it("says so when the browser cannot read the number in the field", async () => {
        const wrapper = mount(Input, {
            props: { type: "number", name: "margin", modelValue: "" },
            global: { components: { FormFeedback, Label } },
        });
        const field = wrapper.find("input");
        await field.trigger("blur");
        expect(wrapper.text()).toBe("");

        // What a browser reports for "12,5" on an English page: text in the field, but no value
        Object.defineProperty(field.element, "validity", { value: { badInput: true } });
        await field.trigger("blur");
        expect(wrapper.text()).toContain(UNREADABLE);

        await wrapper.setProps({ modelValue: "12.5" });
        expect(wrapper.text()).toBe("");
    });
});
