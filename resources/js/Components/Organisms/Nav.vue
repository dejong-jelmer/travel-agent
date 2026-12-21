<script setup>
import { useI18n } from 'vue-i18n';
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import { useHeaderVisibility } from '@/Composables/useHeaderVisibility.js';
import screens from '@/screens.js';

const props = defineProps({
    // The nav floats over a hero image, so it uses white menu items while transparent
    overHero: { type: Boolean, default: false },
});

const { t } = useI18n();
const page = usePage();

const scrolled = ref(false);
const light = computed(() => props.overHero && !scrolled.value);

// On a phone the nav slides out of view on the way down and back on the way up (useHeaderVisibility, which leaves it
// in view from tablet up). It stays while it is near the top of the page and while the mobile menu is open. A move
// counts once it is SCROLL_SLACK px from where the last one ended, so a jittery finger does not make it flicker.
const SCROLL_SLACK = 8;
const { hidden, hideHeader, showHeader } = useHeaderVisibility();
const nav = ref(null);
const menu = ref(null);
let lastY = 0;
let wide = null;

const onScroll = () => {
    const y = window.scrollY;
    scrolled.value = y > 0;
    if (Math.abs(y - lastY) < SCROLL_SLACK) return;

    const down = y > lastY;
    lastY = y;
    if (down && y > nav.value.offsetHeight && !menu.value?.isOpen) hideHeader();
    else if (!down) showHeader();
};

onMounted(() => {
    lastY = window.scrollY;
    scrolled.value = lastY > 0;
    window.addEventListener('scroll', onScroll, { passive: true });
    // Turning a phone to a width from tablet up brings the nav back
    wide = window.matchMedia(`(min-width: ${screens.tablet})`);
    wide.addEventListener('change', showHeader);
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    wide?.removeEventListener('change', showHeader);
    showHeader();
});

// "More" dropdown: legal/informational links (mirrors the footer)
const moreItems = computed(() => [
    { label: t('footer.conditions'), href: route('terms') },
    { label: t('footer.privacy'), href: route('privacy') },
    { label: t('footer.guarantee'), href: route('guarantee') },
    { label: t('footer.vvkr'), href: route('vvkr') },
    { label: t('footer.sustainability'), href: route('sustainability') },
]);

const links = computed(() => ({
    home: {
        label: t('nav.home'),
        path: route('home'),
    },
    trips: {
        label: t('nav.trips'),
        path: route('trips.index'),
    },
    about: {
        label: t('nav.about'),
        path: route('about'),
    },
    blog: {
        label: t('nav.blog'),
        path: route('blog.index'),
    }
}));
</script>

<template>
    <!-- Slid out of view it can still take the focus: it then comes back -->
    <nav ref="nav"
        class="relative py-1 tablet:py-2 transition-colors motion-safe:transition-[color,background-color,border-color,transform] duration-300"
        :class="[scrolled ? 'bg-white border-b border-brand-accent' : 'bg-transparent', { '-translate-y-full': hidden }]"
        @focusin="showHeader">
        <div class="max-w-screen-wide laptop:max-w-screen-desktop mx-auto h-14 tablet:h-20 laptop:h-16 px-6 laptop:px-8 flex items-center justify-between">
            <!-- Logo -->
            <div class="hover:drop-shadow-xl hover:scale-[1.01] transition-all ease-in duration-200">
                <Link :href="route('home')" class="block">
                    <LogoWhite v-if="light"
                        class="w-[110px] tablet:w-[150px] laptop:w-[130px] h-auto" />
                    <Logo v-else
                        class="w-[110px] tablet:w-[150px] laptop:w-[130px]" />
                </Link>
            </div>

            <!-- Desktop Navigation Links -->
            <div class="hidden tablet:flex items-center gap-x-8 laptop:gap-x-10 desktop:gap-x-12">
                <NavLink v-for="link in links" v-show="link.path !== route('home')" :key="link.label" :href="link.path" :label="link.label" variant="desktop" :light="light" />
                <NavDropdown :label="$t('nav.more')" :items="moreItems" variant="desktop" :light="light" />
                <!-- A message or a call; the menu lines up with the right edge, as the button ends the nav. From laptop
                     only: on a tablet the links leave no room for it. -->
                <MessageMenu align="right" class="hidden laptop:block"
                    button-class="inline-flex items-center bg-brand-accent hover:bg-brand-accent/90 text-white font-bold text-base whitespace-nowrap px-5 py-2 rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-accent">
                    {{ $t('socials.message_button') }}
                </MessageMenu>
            </div>

            <!-- Mobile Menu -->
            <MobileMenu ref="menu" class="tablet:hidden" :light="light">
                <template #default="{ closeMenu }">
                    <NavLink v-for="link in links" :key="link.label" :href="link.path" :label="link.label" variant="mobile"
                        @click="closeMenu" />
                    <NavDropdown :label="$t('nav.more')" :items="moreItems" variant="mobile" @close="closeMenu" />
                </template>
            </MobileMenu>
        </div>
    </nav>
</template>
