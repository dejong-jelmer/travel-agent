import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import AmountInput from "@/Components/Molecules/AmountInput.vue";
import FormFeedback from "@/Components/Atoms/FormFeedback.vue";
import Input from "@/Components/Molecules/Input.vue";
import Label from "@/Components/Atoms/Label.vue";

// Like a v-model on the field
const mountField = (props) => {
    const wrapper = mount(AmountInput, {
        props: {
            name: "amount",
            "onUpdate:modelValue": (modelValue) => wrapper.setProps({ modelValue }),
            ...props,
        },
        global: { components: { FormFeedback, Input, Label } },
    });

    return wrapper;
};

const field = (wrapper) => wrapper.find("input");

describe("AmountInput", () => {
    it("reads the amount and leaves the text as it was typed", async () => {
        const wrapper = mountField({ modelValue: null });

        await field(wrapper).setValue("423,");
        expect(wrapper.props("modelValue")).toBe(423);
        expect(field(wrapper).element.value).toBe("423,");

        await field(wrapper).setValue("423,60");
        expect(wrapper.props("modelValue")).toBe(423.6);
        expect(field(wrapper).element.value).toBe("423,60");
    });

    it("says so when it cannot read the amount", async () => {
        const wrapper = mountField({ modelValue: null });
        expect(wrapper.text()).toBe("");

        await field(wrapper).setValue("12,3,4");
        expect(wrapper.props("modelValue")).toBeNaN();
        expect(wrapper.text()).toBe("Voer een geldig bedrag in.");

        await field(wrapper).setValue("12,34");
        expect(wrapper.text()).toBe("");
    });

    it("shows an amount that comes from outside", async () => {
        const wrapper = mountField({ modelValue: 423.6 });
        expect(field(wrapper).element.value).toBe("423,6");

        await wrapper.setProps({ modelValue: 1250 });
        expect(field(wrapper).element.value).toBe("1250");
    });

    it("goes to the next step with the arrow keys, like a number field", async () => {
        const wrapper = mountField({ modelValue: 30, step: 25 });

        await field(wrapper).trigger("keydown", { key: "ArrowUp" });
        expect(field(wrapper).element.value).toBe("50");

        await field(wrapper).trigger("keydown", { key: "ArrowDown" });
        await field(wrapper).trigger("keydown", { key: "ArrowDown" });
        await field(wrapper).trigger("keydown", { key: "ArrowDown" });
        expect(field(wrapper).element.value).toBe("0");
    });
});
