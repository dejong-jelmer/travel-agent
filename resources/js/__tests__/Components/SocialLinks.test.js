import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";

const page = { props: {} };
vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

import SocialLinks from "@/Components/Molecules/SocialLinks.vue";
import MessageMenu from "@/Components/Molecules/MessageMenu.vue";
import MessageButton from "@/Components/Atoms/MessageButton.vue";
import TripPlanCard from "@/Components/Organisms/TripPlanCard.vue";
import Trust from "@/Components/Organisms/Trust.vue";
import TripDepartures from "@/Components/Organisms/TripDepartures.vue";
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

    it("offers the message apps, e-mail, the contact form and a call once opened, with the message filled in where it fits", async () => {
        const wrapper = mountMenu({ message: "Hoi Jelmer" });
        expect(wrapper.find('[data-testid="message-menu"]').exists()).toBe(false);

        const options = await openMenu(wrapper);

        expect(Object.keys(options)).toEqual(["whatsapp", "signal", "sms", "email", "contact-form", "meeting"]);
        expect(options.whatsapp.attributes("href")).toBe("https://wa.me/31614995867?text=Hoi%20Jelmer");
        expect(options.signal.attributes("href")).toBe(SOCIALS.signal);
        expect(options.sms.attributes("href")).toBe("sms:+31614995867?&body=Hoi%20Jelmer");
        expect(options.email.text()).toBe("Stuur een e-mail");
        // The address stays out of the page until the click, see the anti-spam links
        expect(options.email.attributes("href")).toBe("#");
        expect(options["contact-form"].text()).toBe("Contactformulier");
        expect(options["contact-form"].attributes("href")).toBe("#contact");
        expect(options.meeting.text()).toBe("Plan een gesprek");
        expect(options.meeting.attributes("href")).toBe("https://calendly.com/jelmer-omdatwereizen/new-meeting?a1=Hoi%20Jelmer");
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

    it("leaves out a message app that is not set, but always offers e-mail, the contact form and a call", async () => {
        page.props.socials.signal = null;
        expect(Object.keys(await openMenu(mountMenu()))).toEqual(["whatsapp", "sms", "email", "contact-form", "meeting"]);

        page.props = {};
        expect(Object.keys(await openMenu(mountMenu()))).toEqual(["email", "contact-form", "meeting"]);
    });

    describe("the address below the e-mail option", () => {
        // The anti-spam forms of AntiSpamEmailService: "domain!tld!local" reversed as hex, and spans with a decoy
        const link = [..."omdatwereizen!nl!info"].reverse().map((c) => c.charCodeAt(0).toString(16)).join("");
        const display = '<span class="txt">info</span><span class="data">&#64;</span><span class="info">omdatwereizen</span>'
            + '<span class="text" aria-hidden="true">-info</span><span class="content">&#46;nl</span>';

        const openWithAddress = async () => {
            page.props.contact = { mail: { link, display } };
            const wrapper = mountMenu();
            await openMenu(wrapper);

            return wrapper;
        };

        afterEach(() => {
            delete navigator.clipboard;
            vi.useRealTimers();
        });

        it("shows the address in its anti-spam form, with the decoy hidden, and leaves it out without one", async () => {
            const address = (await openWithAddress()).get('[data-testid="message-email-address"]');

            expect(address.attributes("aria-label")).toBe("Kopieer het e-mailadres");
            const shown = address.get("span.break-all");
            expect(shown.findAll("span")).toHaveLength(5);
            expect(shown.classes()).toContain("[&>span:nth-child(4)]:hidden");

            page.props.contact = {};
            const withoutAddress = mountMenu();
            await openMenu(withoutAddress);
            expect(withoutAddress.find('[data-testid="message-email-address"]').exists()).toBe(false);
        });

        it("copies the decoded address on a click and says so for a moment", async () => {
            vi.useFakeTimers();
            const writeText = vi.fn().mockResolvedValue();
            Object.defineProperty(navigator, "clipboard", { value: { writeText }, configurable: true });
            const wrapper = await openWithAddress();
            const address = wrapper.get('[data-testid="message-email-address"]');

            await address.trigger("click");
            await flushPromises();

            expect(writeText).toHaveBeenCalledWith("info@omdatwereizen.nl");
            // The confirmation takes the place of the address for a moment
            expect(address.text()).toBe("Gekopieerd");
            expect(wrapper.get('[aria-live="polite"]').text()).toBe("Gekopieerd");

            vi.advanceTimersByTime(2000);
            await flushPromises();
            expect(address.text()).not.toContain("Gekopieerd");
            expect(address.text()).toContain("omdatwereizen");
        });

        it("falls back to the copy command where the Clipboard API is missing, as on http", async () => {
            Object.defineProperty(navigator, "clipboard", { value: undefined, configurable: true });
            document.execCommand = vi.fn().mockReturnValue(true);
            const wrapper = await openWithAddress();

            await wrapper.get('[data-testid="message-email-address"]').trigger("click");
            await flushPromises();

            expect(document.execCommand).toHaveBeenCalledWith("copy");
            expect(wrapper.get('[data-testid="message-email-address"]').text()).toContain("Gekopieerd");
            expect(document.querySelector("textarea")).toBeNull();
        });
    });

    it("leads the contact form option to the url it is given, such as one that fills in the trip", async () => {
        const options = await openMenu(mountMenu({ contactFormUrl: "?reis=verona#contact" }));

        expect(options["contact-form"].attributes("href")).toBe("?reis=verona#contact");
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
                encodeURIComponent("Ik heb een vraag over De Vézère-vallei & Bordeaux: "),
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
        expect(options.meeting.attributes("href")).toBe("https://calendly.com/jelmer-omdatwereizen/new-meeting");
    });
});

describe("TripDepartures", () => {
    const departure = (attributes = {}) => ({
        id: 7, departs_on: "2027-06-20", returns_on: "2027-06-26", duration_in_days: 7, price_per_person: 129500,
        single_supplement: null, availability: "available", seats_left: null, is_guaranteed: true, min_participants: 6,
        decision_date: null, ...attributes,
    });

    const mountList = (departures) => mount(TripDepartures, { props: { tripName: "Verona", departures } });

    // The message of the question about the first departure, decoded from its WhatsApp link
    const messageOf = async (wrapper) => {
        const options = await openMenu(wrapper.get('[data-testid="departure-question-7"]'));

        return decodeURIComponent(options.whatsapp.attributes("href").split("?text=")[1]);
    };

    it("offers a question about each departure that can be requested, and sends the departure along to Calendly", async () => {
        const wrapper = mountList([departure(), departure({ id: 8, availability: "full" })]);
        const question = wrapper.get('[data-testid="departure-question-7"]');

        expect(question.text()).toBe("Stel een vraag");
        expect(wrapper.find('[data-testid="departure-question-8"]').exists()).toBe(false);
        const options = await openMenu(question);
        const message = encodeURIComponent("Ik heb een vraag over Verona, 20–26 juni 2027: ");
        expect(options.whatsapp.attributes("href")).toBe(`https://wa.me/31614995867?text=${message}`);
        expect(options.meeting.attributes("href")).toBe(
            `https://calendly.com/jelmer-omdatwereizen/new-meeting?a1=${message}&utm_content=departure-7`,
        );
    });

    it("starts the question with what is uncertain about a departure that is not guaranteed yet", async () => {
        expect(await messageOf(mountList([departure({ is_guaranteed: false, min_participants: 4 })])))
            .toBe("Ik heb een vraag over Verona, 20–26 juni 2027 (gaat door vanaf 4 deelnemers): ");
    });

    it("starts the question with the seats left of a guaranteed departure that is almost full", async () => {
        expect(await messageOf(mountList([departure({ availability: "few_seats", seats_left: 2 })])))
            .toBe("Ik heb een vraag over Verona, 20–26 juni 2027 (nog 2 plaatsen): ");
        expect(await messageOf(mountList([departure({ availability: "few_seats", seats_left: 1 })])))
            .toBe("Ik heb een vraag over Verona, 20–26 juni 2027 (nog 1 plaats): ");
    });

    it("writes a period across months or years in full", async () => {
        expect(await messageOf(mountList([departure({ departs_on: "2027-04-30", returns_on: "2027-05-02" })])))
            .toBe("Ik heb een vraag over Verona, 30 april – 2 mei 2027: ");
        expect(await messageOf(mountList([departure({ departs_on: "2026-12-30", returns_on: "2027-01-02" })])))
            .toBe("Ik heb een vraag over Verona, 30 december 2026 – 2 januari 2027: ");
    });
});
