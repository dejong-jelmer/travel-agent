const DEFAULT_LOCALE = "nl-NL";

/**
 * Format an amount in cents as a euro amount.
 *
 * Defaults to Dutch formatting, like useDateFormatter does for dates; pass a
 * locale to follow the admin's language instead.
 */
export function formatCents(cents, locale = DEFAULT_LOCALE) {
    return new Intl.NumberFormat(locale, {
        style: "currency",
        currency: "EUR",
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format((cents ?? 0) / 100);
}

const PLAIN_AMOUNT = /^(\d+([.,]\d{0,2})?|[.,]\d{1,2})$/;
const AMOUNT_WITH_THOUSANDS = /^[1-9]\d{0,2}((\.\d{3})+(,\d{0,2})?|(,\d{3})+(\.\d{0,2})?)$/;

/**
 * Read an amount in euros as it was typed, with a comma or a point as the
 * decimal mark: "423,6", "423.60" or "1.012,60". Cents have two digits, so a
 * mark with three digits behind it separates the thousands: "1.012" is 1012.
 *
 * @param {string} text
 * @returns {number|string} An empty string without an amount, NaN for text that is not an amount.
 */
export function parseAmount(text) {
    const typed = text.replace(/[\s€]/g, "");

    if (typed === "") return "";
    if (PLAIN_AMOUNT.test(typed)) return Number(typed.replace(",", "."));
    if (!AMOUNT_WITH_THOUSANDS.test(typed)) return NaN;

    const [thousandsMark] = typed.match(/[.,]/);

    return Number(typed.replaceAll(thousandsMark, "").replace(",", "."));
}
