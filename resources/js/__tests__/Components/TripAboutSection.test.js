import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripAboutSection from "@/Components/Organisms/TripAboutSection.vue";
import TripSleepingComparison from "@/Components/Organisms/TripSleepingComparison.vue";
import TripTimetable from "@/Components/Organisms/TripTimetable.vue";
import TripAboutTips from "@/Components/Organisms/TripAboutTips.vue";
import TripAboutPeriod from "@/Components/Organisms/TripAboutPeriod.vue";

const empty = {
    title: null,
    period: [],
    outward: null,
    return: null,
    tips: [],
    sleeping: null,
    timetable: null,
    localTransport: null,
    accommodation: null,
    additional: null,
};

const options = [
    { id: 1, label: "Ligrijtuig voor zes", space: "Gedeelde coupé", lockable: "Ja", washing: "Gedeeld", bed: "Couchette", breakfast: "Eenvoudig" },
    { id: 2, label: "Minicabine", space: "Eigen cabine", lockable: "Ja", washing: "Gedeeld", bed: "190 bij 63,5 cm", breakfast: "Eenvoudig" },
];

const rows = (count, prefix) => Array.from({ length: count }, (_, index) => ({ station: `${prefix} ${index + 1}`, time: `0${index}:15` }));

const mountSection = (about) => mount(TripAboutSection, { props: { about: { ...empty, ...about } }, global: { directives: { reveal: {} } } });

describe("TripAboutSection", () => {
    it("names the section with the eyebrow and shows the trip's heading as h2", () => {
        const wrapper = mountSection({ title: "De reis heen en terug", localTransport: { title: "Vervoer ter plaatse", html: "<p>Te voet.</p>" } });

        expect(wrapper.get("section").attributes("aria-labelledby")).toBe("over-deze-reis-heading");
        expect(wrapper.get("#over-deze-reis-heading").text()).toBe("Over deze reis");
        expect(wrapper.get("#over-deze-reis-heading").classes()).toEqual(expect.arrayContaining(["text-[13px]", "font-semibold", "tracking-[0.14em]", "text-brand-accent"]));
        expect(wrapper.get("h2").text()).toBe("De reis heen en terug");
    });

    it("has no h2 without a heading, the eyebrow carrying the section", () => {
        const wrapper = mountSection({ localTransport: { title: "Vervoer ter plaatse", html: "<p>Te voet.</p>" } });

        expect(wrapper.find("h2").exists()).toBe(false);
        expect(wrapper.find("#over-deze-reis-heading").exists()).toBe(true);
    });

    it("renders only the blocks that have content, in page order", () => {
        const wrapper = mountSection({
            outward: { title: "Heenreis", html: "<p>Heen.</p>" },
            localTransport: { title: "Vervoer ter plaatse", html: "<p>Te voet.</p>" },
            additional: { title: "Goed om te weten", html: "<p>VeronaCard.</p>" },
        });

        expect(wrapper.findAll("h3").map((h3) => h3.text())).toEqual(["Heenreis", "Vervoer ter plaatse", "Goed om te weten"]);
        expect(wrapper.find("dl").exists()).toBe(false);
        expect(wrapper.find("table").exists()).toBe(false);
        expect(wrapper.find("ul").exists()).toBe(false);
    });

    it("shows no comparison for a day train trip without sleeping options", () => {
        const wrapper = mountSection({ outward: { title: "Heenreis", html: "<p>Met de dagtrein.</p>" } });

        expect(wrapper.text()).not.toContain("Slapen in de nachttrein");
        expect(wrapper.findComponent(TripSleepingComparison).exists()).toBe(false);
    });
});

describe("TripAboutPeriod", () => {
    it("puts the travel period and the departure dates side by side with the label above the line", () => {
        const wrapper = mount(TripAboutPeriod, { props: { items: [
            { label: "Reisperiode", text: "Het hele jaar" },
            { label: "Vertrekdata", text: "Dagelijks" },
        ] } });

        const items = wrapper.findAll("dl > div");
        expect(items.map((item) => item.classes())).toEqual([expect.arrayContaining(["flex-[1_1_260px]"]), expect.arrayContaining(["flex-[1_1_260px]"])]);
        expect(items[0].get("dt").text()).toBe("Reisperiode");
        expect(items[0].get("dt").classes()).toContain("font-medium");
        expect(items[0].get("dd").text()).toBe("Het hele jaar");
    });
});

describe("TripAboutTips", () => {
    it("shows the tips as cards on the teal tint, two in a row from 640px on", () => {
        const wrapper = mount(TripAboutTips, { props: { tips: [{ title: "Oordopjes", text: "<p>Neem ze <strong>mee</strong>.</p>" }, { title: "Ontbijt", text: "<p>Eenvoudig.</p>" }] }, global: { directives: { reveal: {} } } });

        expect(wrapper.get("ul").classes()).toEqual(expect.arrayContaining(["grid-cols-1", "min-[640px]:grid-cols-2"]));
        const card = wrapper.get("li");
        expect(card.classes()).toEqual(expect.arrayContaining(["bg-brand-primary/10", "rounded-[18px]", "p-[22px]"]));
        expect(card.get("h4").text()).toBe("Oordopjes");
        expect(card.get("h4").classes()).toContain("text-[17px]");
        expect(card.get("h4 + div").classes()).toEqual(expect.arrayContaining(["prose", "text-[15px]"]));
        expect(card.get("h4 + div").html()).toContain("<strong>mee</strong>");
    });
});

describe("TripSleepingComparison", () => {
    const mountComparison = (notes = []) => mount(TripSleepingComparison, { props: { options, notes } });

    it("compares the options in a table with a 118px label column from 640px on", () => {
        const wrapper = mountComparison();
        const table = wrapper.get("table");

        expect(wrapper.get("h3").text()).toBe("Slapen in de nachttrein");
        expect(table.element.parentElement.className).toContain("hidden min-[640px]:block");
        expect(table.get("col").classes()).toContain("w-[118px]");
        expect(table.get("thead").classes()).toContain("bg-brand-primary/10");
        expect(table.findAll("thead th").map((th) => th.text())).toEqual(["Ligrijtuig voor zes", "Minicabine"]);
        expect(table.findAll("tbody th").map((th) => th.text())).toEqual(["Ruimte", "Afsluitbaar", "Wassen", "Bed", "Ontbijt"]);
        expect(table.findAll("tbody tr")[3].findAll("td").map((td) => td.text())).toEqual(["Couchette", "190 bij 63,5 cm"]);
    });

    it("stacks a card per option below 640px, with label and value per row, instead of a table that scrolls", () => {
        const wrapper = mountComparison();
        const cards = wrapper.findAll("ul > li");

        expect(wrapper.get("ul").classes()).toContain("min-[640px]:hidden");
        expect(cards.map((card) => card.get("h4").text())).toEqual(["Ligrijtuig voor zes", "Minicabine"]);
        expect(cards[1].findAll("dt").map((dt) => dt.text())).toEqual(["Ruimte", "Afsluitbaar", "Wassen", "Bed", "Ontbijt"]);
        expect(cards[1].findAll("dd").map((dd) => dd.text())).toEqual(["Eigen cabine", "Ja", "Gedeeld", "190 bij 63,5 cm", "Eenvoudig"]);
        expect(wrapper.html()).not.toContain("overflow-x");
    });

    it("shows the notes as plain lines below, outside the comparison", () => {
        const wrapper = mountComparison(["Het bed is 190 cm lang.", "Op zondag geen minicabine."]);

        const notes = wrapper.findAll(":scope > div > p");
        expect(notes.map((note) => note.text())).toEqual(["Het bed is 190 cm lang.", "Op zondag geen minicabine."]);
        expect(wrapper.get("table").text()).not.toContain("Het bed is 190 cm lang.");
    });
});

describe("TripTimetable", () => {
    const disclaimer = "Deze tijden zijn een indicatie.";

    it("fits twelve rows in two cards side by side on the sand tint, with the disclaimer below", () => {
        const wrapper = mount(TripTimetable, { props: { outbound: rows(6, "Heen"), return: rows(6, "Terug"), disclaimer } });

        const cards = wrapper.findAll(".flex-wrap > div");
        expect(cards).toHaveLength(2);
        for (const card of cards) {
            expect(card.classes()).toEqual(expect.arrayContaining(["flex-[1_1_260px]", "bg-brand-sand", "rounded-[18px]"]));
        }
        expect(wrapper.findAll("dl > div")).toHaveLength(12);
        expect(cards[0].get("dl > div").text()).toContain("Heen 1");
        expect(cards[0].get("dt").text()).toBe("Heen 1");
        expect(cards[0].get("dd").text()).toBe("00:15");
        expect(cards[0].get("dl").classes()).toContain("divide-y");
        expect(wrapper.get(":scope > p").text()).toBe(disclaimer);
        expect(wrapper.get(":scope > p").classes()).toEqual(expect.arrayContaining(["text-[14px]", "text-brand-light"]));
    });

    it("gives a direction without rows no card", () => {
        const wrapper = mount(TripTimetable, { props: { outbound: rows(3, "Heen"), return: [], disclaimer } });

        expect(wrapper.findAll(".flex-wrap > div")).toHaveLength(1);
        expect(wrapper.get("h4").text()).toBe("Heenreis, vertrek");
    });
});
