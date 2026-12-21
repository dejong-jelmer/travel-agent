import { ref } from 'vue';
import screens from '@/screens.js';

// Whether the site header (Nav) is slid out of view. Only on a phone, where the header and the section menu of the
// trip page leave little room: there it gives way while the visitor scrolls down and comes back on the way up.
// Shared, so the section menu can move the header before it jumps. The data-header-hidden attribute on <html> sets
// --header-h to 0 (app.css); it is set at once rather than after a render, so a jump right after already counts the
// scroll margin of its section without the header.
const hidden = ref(false);

const isPhone = () => !window.matchMedia(`(min-width: ${screens.tablet})`).matches;

function setHidden(value) {
    hidden.value = value;
    document.documentElement.toggleAttribute('data-header-hidden', value);
}

export function useHeaderVisibility() {
    return {
        hidden,
        hideHeader: () => setHidden(isPhone()),
        showHeader: () => setHidden(false),
    };
}
