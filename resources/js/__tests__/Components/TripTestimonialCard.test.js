import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import TripTestimonialCard from "@/Components/Organisms/TripTestimonialCard.vue";
import ResponsiveImage from "@/Components/Atoms/ResponsiveImage.vue";
import i18n from '@/plugins/i18n.js';

const t = (key) => i18n.global.t(key);

const photo = { id: 7, public_url: '/storage/henk.jpg', width: 800, height: 1000, sources: [] };

const mountCard = (overrides = {}) => mount(TripTestimonialCard, {
    props: {
        testimonial: {
            id: 1,
            quote: 'De grotten waren ouder dan alles wat ik ooit zag.',
            paragraphs: [],
            author_name: 'Henk',
            author_context: null,
            travelled_in: null,
            photo: null,
            link_url: null,
            link_label: null,
            ...overrides,
        },
    },
    global: { components: { ResponsiveImage } },
});

const toggle = (wrapper) => wrapper.find('button[aria-controls]');
const report = (wrapper) => wrapper.find(`#${toggle(wrapper).attributes('aria-controls')}`);

describe("TripTestimonialCard", () => {
    it("renders the quote as a figure with the name and the context line in its caption", () => {
        const wrapper = mountCard({ author_context: 'Mijn vader', travelled_in: 'mei 2024' });

        expect(wrapper.find('figure > blockquote').text()).toBe('De grotten waren ouder dan alles wat ik ooit zag.');
        expect(wrapper.findAll('figure > figcaption p').map(p => p.text())).toEqual(['Henk', 'Mijn vader · mei 2024']);
    });

    it("draws no quotation marks around the quote", () => {
        const wrapper = mountCard();

        expect(wrapper.find('figure svg').exists()).toBe(false);
        expect(wrapper.find('blockquote').text()).not.toMatch(/[“”"„]/);
    });

    it("sets the name darker and heavier than the context line, in the muted token", () => {
        const [name, context] = mountCard({ author_context: 'Mijn vader' }).findAll('figcaption p');

        expect(name.classes()).toEqual(expect.arrayContaining(['font-semibold', 'text-brand-text']));
        expect(context.classes()).toContain('text-brand-light');
        expect(context.classes()).not.toContain('font-semibold');
    });

    it("shows the photo with an empty alt, as the caption names the author", () => {
        const img = mountCard({ photo }).find('img');

        expect(img.exists()).toBe(true);
        expect(img.attributes('alt')).toBe('');
    });

    it("leaves the photo column out without a photo, so the quote takes the full width", () => {
        const wrapper = mountCard();

        expect(wrapper.find('img').exists()).toBe(false);
        expect(wrapper.find('article').element.children).toHaveLength(1);
    });

    it("keeps the collapsed report in the page and toggles it with a real button", async () => {
        const wrapper = mountCard({ paragraphs: ['Eerste alinea.', 'Tweede alinea.'] });

        expect(toggle(wrapper).element.tagName).toBe('BUTTON');
        expect(toggle(wrapper).attributes('type')).toBe('button');
        expect(toggle(wrapper).text()).toBe(t('quote_block.expand'));
        expect(toggle(wrapper).attributes('aria-expanded')).toBe('false');
        expect(report(wrapper).findAll('p').map(p => p.text())).toEqual(['Eerste alinea.', 'Tweede alinea.']);
        expect(report(wrapper).element.inert).toBe(true);
        expect(toggle(wrapper).find('svg').classes()).not.toContain('rotate-180');

        await toggle(wrapper).trigger('click');

        expect(toggle(wrapper).text()).toBe(t('quote_block.collapse'));
        expect(toggle(wrapper).attributes('aria-expanded')).toBe('true');
        expect(report(wrapper).element.inert).toBe(false);
        expect(toggle(wrapper).find('svg').classes()).toContain('rotate-180');

        await toggle(wrapper).trigger('click');

        expect(toggle(wrapper).attributes('aria-expanded')).toBe('false');
        expect(report(wrapper).element.inert).toBe(true);
    });

    it("skips the animations when reduced motion is preferred", () => {
        const wrapper = mountCard({ paragraphs: ['Alinea.'] });

        expect(report(wrapper).classes()).toContain('motion-reduce:transition-none');
        expect(toggle(wrapper).find('svg').classes()).toContain('motion-reduce:transition-none');
    });

    it("shows no button without a report, and the link on its own", () => {
        const wrapper = mountCard({ link_url: 'https://omdatwereizen.nl/mijn-verhalen/vezere', link_label: 'Lees zijn verhaal' });

        expect(wrapper.find('button').exists()).toBe(false);
        expect(wrapper.find('a').text()).toBe('Lees zijn verhaal\u00a0→');
    });

    it("puts the link at the end of the report", () => {
        const wrapper = mountCard({ paragraphs: ['Alinea.'], link_url: 'https://omdatwereizen.nl/mijn-verhalen/vezere' });

        expect(wrapper.findAll('a')).toHaveLength(1);
        expect(report(wrapper).find('a').text()).toBe(`${t('quote_block.read_story')}\u00a0→`);
    });
});
