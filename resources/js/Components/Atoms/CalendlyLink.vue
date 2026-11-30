<script>
// Module scope, so the widget loads once for every link on the page
const CALENDLY_URL = 'https://calendly.com/jelmer-omdatwereizen/new-meeting';
// Loaded without an integrity hash: Calendly serves the widget from one unversioned url and updates it in place, so a
// pinned hash would break the popup on their next release. We trust Calendly's HTTPS host, as with any embed.
const WIDGET_URL = 'https://assets.calendly.com/assets/external/widget';

let widget = null;

const loadWidget = () => widget ??= new Promise((resolve, reject) => {
    const stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.href = `${WIDGET_URL}.css`;

    const script = document.createElement('script');
    script.src = `${WIDGET_URL}.js`;
    script.async = true;
    script.onload = () => resolve(window.Calendly);
    script.onerror = () => {
        // Lets a next click try again
        widget = null;
        stylesheet.remove();
        script.remove();
        reject(new Error('The Calendly widget did not load'));
    };

    document.head.append(stylesheet, script);
});
</script>

<script setup>
// Opens the Calendly scheduling popup. The widget only loads on the first click, so the page itself loads nothing from
// Calendly and sets none of its cookies. Without JavaScript, or when the widget does not load, the scheduling page
// opens in a new tab.
const open = async (event) => {
    // A click with a modifier key opens the link in a new tab or window, which the browser does
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();

    try {
        const calendly = await loadWidget();
        calendly.initPopupWidget({ url: CALENDLY_URL });
    } catch {
        window.open(CALENDLY_URL, '_blank', 'noopener');
    }
};
</script>

<template>
    <a :href="CALENDLY_URL" target="_blank" rel="noopener" @click="open">
        <slot></slot>
    </a>
</template>
