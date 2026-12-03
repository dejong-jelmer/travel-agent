import { describe, it, expect, vi, beforeEach } from "vitest";
import { mount } from "@vue/test-utils";

const page = { props: {} };
vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
}));

import SocialLinks from "@/Components/Molecules/SocialLinks.vue";
import MessageMenu from "@/Components/Molecules/MessageMenu.vue";
import MessageButton from "@/Components/Atoms/MessageButton.vue";
import TripPlanCard from "@/Components/Organisms/TripPlanCard.vue";
import Trust from "@/Components/Organisms/Trust.vue";
import { useSocials } from "@/Composables/useSocials.js";

const SOCIALS = {
    instagram: "https://www.instagram.com/omdat_we_reizen",
    linkedin: "https://www.linkedin.com/in/example",
    whatsapp: "https://wa.me/31614995867",
    sms: "sms:+31614995867",
    signal: "https://signal.me/#eu/example",
};

beforeEach(() => {
    page.props = { socials: { ...SOCIALS } };
});

// Opens the menu of a MessageMenu inside the wrapper and gives its options by key
const openMenu = async (wrapper) => {
    await wrapper.get("button[aria-expanded]").trigger("click");

    return Object.fromEntries(
        wrapper.findAll('[data-testid^="message-"]')
            .filter((option) => option.element.tagName === "A")
            .map((option) => [option.attributes("data-testid").replace("message-", ""), option]),
    );
};

describe("useSocials", () => {
    it("fills in the message of the WhatsApp link, with %20 for a space", () => {
        const { whatsAppUrl } = useSocials();

        expect(whatsAppUrl()).toBe("https://wa.me/31614995867");
        expect(whatsAppUrl("Hoi, een vraag & meer?")).toBe(
            "https://wa.me/31614995867?text=Hoi%2C%20een%20vraag%20%26%20meer%3F",
        );
    });

    it("fills in the message of the sms link in a form both iOS and Android read", () => {
        const { smsUrl } = useSocials();

        expect(smsUrl()).toBe("sms:+31614995867");
        expect(smsUrl("Hoi Jelmer")).toBe("sms:+31614995867?&body=Hoi%20Jelmer");
    });

    it("gives null for a profile that is not set", () => {
        page.props = {};
        const { instagram, linkedin, signal, whatsAppUrl, smsUrl } = useSocials();

        expect([instagram, linkedin, signal, whatsAppUrl("Hoi"), smsUrl("Hoi")]).toEqual([null, null, null, null, null]);
    });
});

describe("SocialLinks", () => {
    it("links to WhatsApp, Instagram and LinkedIn in a new tab, each with its own label", () => {
        const links = mount(SocialLinks).findAll("a");

        expect(links.map((link) => link.attributes("href"))).toEqual([
            SOCIALS.whatsapp,
            SOCIALS.instagram,
            SOCIALS.linkedin,
        ]);
        expect(links.map((link) => link.attributes("aria-label"))).toEqual([
            "Stuur me een berichtje via WhatsApp",
            "Volg Omdat We Reizen op Instagram",
            "Volg mij op LinkedIn",
        ]);
        links.forEach((link) => {
            expect(link.attributes("target")).toBe("_blank");
            expect(link.attributes("rel")).toBe("noopener noreferrer");
        });
    });

    it("leaves out a profile that is not set, and the list when none is", () => {
        page.props.socials.linkedin = null;
        expect(mount(SocialLinks).findAll("a")).toHaveLength(2);

        page.props = {};
        expect(mount(SocialLinks).find("ul").exists()).toBe(false);
    });
});

describe("MessageMenu", () => {
    const mountMenu = (props = {}) => mount(MessageMenu, { props, slots: { default: "Stel een vraag" } });

    it("offers WhatsApp, Signal, SMS and a call once opened, with the message filled in where the app takes one", async () => {
        const wrapper = mountMenu({ message: "Hoi Jelmer" });
        expect(wrapper.find('[data-testid="message-menu"]').exists()).toBe(false);

        const options = await openMenu(wrapper);

        expect(Object.keys(options)).toEqual(["whatsapp", "signal", "sms", "meeting"]);
        expect(options.whatsapp.attributes("href")).toBe("https://wa.me/31614995867?text=Hoi%20Jelmer");
        expect(options.signal.attributes("href")).toBe(SOCIALS.signal);
        expect(options.sms.attributes("href")).toBe("sms:+31614995867?&body=Hoi%20Jelmer");
        expect(options.meeting.text()).toBe("Plan een gesprek");
        expect(options.meeting.attributes("href")).toBe("https://calendly.com/jelmer-omdatwereizen/new-meeting");
        expect(wrapper.get('[data-testid="message-menu"]').text()).toContain("Kies hoe je me bereikt");
    });

    it("opens the apps in a new tab, but SMS in place", async () => {
        const options = await openMenu(mountMenu());

        for (const key of ["whatsapp", "signal"]) {
            expect(options[key].attributes("target")).toBe("_blank");
            expect(options[key].attributes("rel")).toBe("noopener noreferrer");
        }
        expect(options.sms.attributes("target")).toBeUndefined();
    });

    it("hides SMS on devices with a mouse", async () => {
        const options = await openMenu(mountMenu());

        expect(options.sms.element.parentElement.className).toContain("[@media(hover:hover)_and_(pointer:fine)]:hidden");
        expect(options.whatsapp.element.parentElement.className).toBe("");
    });

    it("leaves out a message option that is not set, but always offers a call", async () => {
        page.props.socials.signal = null;
        expect(Object.keys(await openMenu(mountMenu()))).toEqual(["whatsapp", "sms", "meeting"]);

        page.props = {};
        expect(Object.keys(await openMenu(mountMenu()))).toEqual(["meeting"]);
    });

    it("opens above the button when asked", async () => {
        const wrapper = mountMenu({ placement: "top", align: "right" });
        await openMenu(wrapper);

        expect(wrapper.get('[data-testid="message-menu"]').classes()).toEqual(
            expect.arrayContaining(["bottom-full", "right-0"]),
        );
    });
});

describe("MessageButton", () => {
    it("opens the menu with the message filled in, and is named on screens that show only its icon", async () => {
        const wrapper = mount(MessageButton, { props: { message: "Hoi Jelmer" } });

        expect(wrapper.get("button").attributes("aria-label")).toBe("Stel een vraag");
        const options = await openMenu(wrapper);
        expect(options.whatsapp.attributes("href")).toBe("https://wa.me/31614995867?text=Hoi%20Jelmer");
    });

    it("sits above a bottom bar on phones and tablets when raised", () => {
        const wrapperClasses = (props) => mount(MessageButton, { props }).get('[data-testid="message-button"]').classes();

        expect(wrapperClasses({})).toContain("bottom-4");
        expect(wrapperClasses({ raised: true })).toContain("bottom-[128px]");
    });

    it("hides while the footer is in view, which has the same links", async () => {
        let report;
        vi.stubGlobal("IntersectionObserver", class {
            constructor(callback) { report = callback; }
            observe() {}
            disconnect() {}
        });
        document.body.innerHTML = "<footer></footer>";

        const wrapper = mount(MessageButton);
        const button = () => wrapper.get('[data-testid="message-button"]');
        expect(button().classes()).not.toContain("invisible");

        report([{ isIntersecting: true }]);
        await wrapper.vm.$nextTick();
        expect(button().classes()).toContain("invisible");

        report([{ isIntersecting: false }]);
        await wrapper.vm.$nextTick();
        expect(button().classes()).not.toContain("invisible");

        wrapper.unmount();
        vi.unstubAllGlobals();
        document.body.innerHTML = "";
    });
});

describe("TripPlanCard", () => {
    const mountCard = () => mount(TripPlanCard, {
        props: { tripName: "De Vézère-vallei & Bordeaux" },
        global: { stubs: { BaseCard: { template: "<section><slot /></section>" }, Button: { template: "<button><slot /></button>" } } },
    });

    it("asks a question about the trip by message, with the trip in the message", async () => {
        const wrapper = mountCard();
        const question = wrapper.get('[data-testid="trip-question"]');

        expect(question.text()).toBe("Stel een vraag over deze reis");
        const options = await openMenu(question);
        expect(options.whatsapp.attributes("href")).toBe(
            "https://wa.me/31614995867?text=" +
                encodeURIComponent("Hoi, ik heb een vraag over de reis De Vézère-vallei & Bordeaux."),
        );
    });
});

describe("Trust", () => {
    it("offers to ask me a question next to the link to my story, without a message filled in", async () => {
        const wrapper = mount(Trust, {
            global: {
                stubs: { ResponsiveImage: true, TrustCard: true, DefaultLink: { template: "<a><slot /></a>" } },
                mocks: { route: () => "/over-mij" },
                directives: { reveal: {} },
            },
        });

        expect(wrapper.get("button[aria-expanded]").text()).toContain("Stel een vraag");
        const options = await openMenu(wrapper);
        expect(options.whatsapp.attributes("href")).toBe(SOCIALS.whatsapp);
    });
});
