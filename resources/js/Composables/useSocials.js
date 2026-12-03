import { usePage } from '@inertiajs/vue3'

/**
 * Fills in a message as the given query parameter. Encoded with encodeURIComponent rather than URLSearchParams, which
 * writes a space as a plus sign that the apps may show as such.
 */
const withMessage = (url, separator, message) => (message ? `${url}${separator}${encodeURIComponent(message)}` : url)

/**
 * The social profiles of config/socials.php, which every page gets as the shared prop `socials`. A profile that is not
 * set is null, so a component can leave its link out.
 *
 * @returns {{
 *     instagram: string|null,
 *     linkedin: string|null,
 *     signal: string|null,
 *     whatsAppUrl: (message?: string|null) => string|null,
 *     smsUrl: (message?: string|null) => string|null,
 * }}
 */
export function useSocials() {
    const socials = usePage()?.props?.socials ?? {}

    return {
        instagram: socials.instagram ?? null,
        linkedin: socials.linkedin ?? null,
        // Signal takes no message in its links
        signal: socials.signal ?? null,
        // The link to the WhatsApp chat, with the message filled in when one is given
        whatsAppUrl: (message = null) => (socials.whatsapp ? withMessage(socials.whatsapp, '?text=', message) : null),
        // The sms link, with the message filled in when one is given. iOS reads the body after an ampersand, Android
        // after a question mark; '?&body=' works on both.
        smsUrl: (message = null) => (socials.sms ? withMessage(socials.sms, '?&body=', message) : null),
    }
}
