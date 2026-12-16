import defaultTheme from "tailwindcss/defaultTheme";
import typography from "@tailwindcss/typography";
import screens from "./resources/js/screens.js";

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: "media",
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
    ],
    theme: {
        extend: {
            fontFamily: {
                // The body font: Preflight sets it on html, so text only needs a class to switch to the display font
                sans: [
                    "Poppins",
                    "system-ui",
                    ...defaultTheme.fontFamily.sans,
                ],
                // Headings (h1 to h4 get it in app.css) and what looks like one, such as a price or a day number
                display: ["Fraunces", "Georgia", "serif"],
                caveat: [
                    "Caveat",
                    "system-ui",
                    ...defaultTheme.fontFamily.sans,
                ]
            },
            colors: {
                // Brand identity colors
                brand: {
                    primary: "#2d5f6e",
                    accent: "#f59e0b",
                    secondary: "#f5f0e8",
                    // Surface of the journey section on a day train trip
                    sand: "#f7f2ea",
                    text: "#1e2d3d",
                    light: "#4d6f80",
                    subtle: "#afcb98",
                    earth: "#dcc7aa",
                    link: "#82b2ca",
                    background: "#f5f5f5",
                },
                // Status feedback colors
                status: {
                    error: "#dc3545",
                    success: "#198754",
                    warning: "#ffc107",
                    info: "#0d6efd",
                },
            },
            // Height of the Topbar above the nav (py-2 + h-7 logos + border-b), the same on every screen
            "topbar-height": {
                DEFAULT: "45px",
            },
            // Height of the sticky header while scrolled (Nav: h-16 + py-2 + border-b)
            "header-height": {
                laptop: "81px",
            },
            screens: screens, // {phone: '0px', tablet: '600px', laptop: '900px', desktop: '1350px', wide: '1600px'}
            typography: ({ theme }) => ({
                brand: {
                    css: {
                        h2: {
                            color: theme("colors.brand.primary"),
                            fontWeight: "600",
                            fontSize: theme("fontSize.xl")[0],
                            lineHeight: theme("fontSize.xl")[1].lineHeight,
                            marginBottom: theme("spacing.6"),

                            [`@media (min-width: ${screens.laptop})`]: {
                                fontSize: theme("fontSize.2xl")[0],
                                lineHeight: theme("fontSize.2xl")[1].lineHeight,
                            },
                        },
                        h3: {
                            color: theme("colors.brand.primary"),
                            fontWeight: "600",
                            fontSize: theme("fontSize.base")[0],
                            lineHeight: theme("fontSize.base")[1].lineHeight,
                            marginTop: theme("spacing.6"),
                            marginBottom: theme("spacing.2"),
                            [`@media (min-width: ${screens.tablet})`]: {
                                fontSize: theme("fontSize.lg")[0],
                                lineHeight: theme("fontSize.lg")[1].lineHeight,
                            },
                        },
                        p: {
                            color: theme("colors.brand.text"),
                            fontWeight: "400",
                            fontSize: theme("fontSize.base")[0],
                            lineHeight: theme("fontSize.base")[1].lineHeight,
                            marginTop: theme("spacing.0"),
                            marginBottom: theme("spacing.4"),
                            [`@media (min-width: ${screens.tablet})`]: {
                                fontSize: theme("fontSize.base")[0],
                                lineHeight: theme("fontSize.base")[1].lineHeight,
                            },
                        },
                    },
                },
            }),
        },
    },
    plugins: [typography],
};
