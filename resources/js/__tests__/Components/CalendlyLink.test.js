import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";

const CALENDLY_URL = 'https://calendly.com/jelmer-omdatwereizen/new-meeting';

let appended;

// A fresh module for every test, as the widget loads once per page
const mountLink = async (props = {}) => {
    const { default: CalendlyLink } = await import("@/Components/Atoms/CalendlyLink.vue");

    return mount(CalendlyLink, { props, slots: { default: 'Plan een gesprek' } });
};

const script = () => appended.find((element) => element.tagName === 'SCRIPT');

describe("CalendlyLink", () => {
    beforeEach(() => {
        vi.resetModules();
        // Keeps the widget out of the document, so the test loads nothing from Calendly
        appended = [];
        vi.spyOn(document.head, 'append').mockImplementation((...elements) => appended.push(...elements));
        window.Calendly = { initPopupWidget: vi.fn() };
    });

    afterEach(() => {
        vi.restoreAllMocks();
        delete window.Calendly;
    });

    it("links to the scheduling page, which opens in a new tab without JavaScript", async () => {
        const link = (await mountLink()).find('a');

        expect(link.attributes('href')).toBe(CALENDLY_URL);
        expect(link.attributes('target')).toBe('_blank');
        expect(link.text()).toBe('Plan een gesprek');
        expect(appended).toEqual([]);
    });

    it("loads the widget on the first click and opens the popup", async () => {
        const wrapper = await mountLink();

        await wrapper.find('a').trigger('click');
        expect(appended.map((element) => element.tagName)).toEqual(['LINK', 'SCRIPT']);
        expect(script().src).toBe('https://assets.calendly.com/assets/external/widget.js');

        script().onload();
        await flushPromises();

        expect(window.Calendly.initPopupWidget).toHaveBeenCalledWith({ url: CALENDLY_URL });
    });

    it("fills in the answer to the first question of the form, in the link and in the popup", async () => {
        const answered = `${CALENDLY_URL}?a1=${encodeURIComponent('Een vraag over Verona & meer')}`;
        const wrapper = await mountLink({ answer: 'Een vraag over Verona & meer' });

        expect(wrapper.find('a').attributes('href')).toBe(answered);
        await wrapper.find('a').trigger('click');
        script().onload();
        await flushPromises();

        expect(window.Calendly.initPopupWidget).toHaveBeenCalledWith({ url: answered });
    });

    it("sends what the booking is about along as utm_content, after the answer", async () => {
        const link = (await mountLink({ answer: 'Hoi', reference: 'departure-7' })).find('a');

        expect(link.attributes('href')).toBe(`${CALENDLY_URL}?a1=Hoi&utm_content=departure-7`);
        expect((await mountLink({ reference: 'departure-7' })).find('a').attributes('href'))
            .toBe(`${CALENDLY_URL}?utm_content=departure-7`);
    });

    it("loads the widget only once", async () => {
        const wrapper = await mountLink();

        await wrapper.find('a').trigger('click');
        script().onload();
        await flushPromises();
        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(appended).toHaveLength(2);
        expect(window.Calendly.initPopupWidget).toHaveBeenCalledTimes(2);
    });

    it("opens the scheduling page in a new tab when the widget does not load", async () => {
        const open = vi.spyOn(window, 'open').mockImplementation(() => null);
        const wrapper = await mountLink();

        await wrapper.find('a').trigger('click');
        script().onerror();
        await flushPromises();

        expect(open).toHaveBeenCalledWith(CALENDLY_URL, '_blank', 'noopener');
        expect(window.Calendly.initPopupWidget).not.toHaveBeenCalled();
    });

    it("leaves a click with a modifier key to the browser", async () => {
        const wrapper = await mountLink();

        await wrapper.find('a').trigger('click', { ctrlKey: true });

        expect(appended).toEqual([]);
    });
});
