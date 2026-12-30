import { describe, it, expect, vi } from "vitest";
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import CampaignForm from "@/Components/Organisms/Forms/CampaignForm.vue";
import Edit from "@/Pages/Admin/Newsletter/Campaign/Edit.vue";

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data) => reactive({ ...data, errors: {} }),
    router: { post: vi.fn() },
}));

const mountEdit = (campaign) => mount(Edit, {
    props: {
        campaign: { id: 3, subject: "Zomer", content: "", preview_text: "", trips: [], ...campaign },
        trips: [],
        statusOptions: [],
    },
    global: {
        components: { CampaignForm },
        stubs: {
            Admin: { template: "<div><slot /></div>" },
            ImageUploader: true, Input: true, TipTap: true, Label: true, Thumbnail: true, Button: true, Select: true, DatePicker: true, FormFooter: true,
        },
    },
});

describe("Editing a newsletter campaign", () => {
    it("shows the time it was sent as the server formats it, in Dutch time", () => {
        const text = mountEdit({
            status: "sent",
            sent_at: "2026-07-10T12:30:00.000000Z",
            sent_at_formatted: "10-07-2026 14:30",
            sent_count: 12,
        }).text();

        expect(text).toContain("10-07-2026 14:30");
        expect(text).not.toContain("2026-07-10T12:30");
    });
});
