/**
 * Booking pricing rules. Every amount in and out is in cents.
 *
 * This mirrors Booking::computeCalculatedPrice() in PHP. The two cannot share
 * code, so they share a specification instead: the vectors in
 * tests/fixtures/booking-price-vectors.json are run against both sides. Change
 * the formula here without changing it there, and the PHP test fails (and the
 * other way around).
 */

const MAX_MARGIN_PERCENTAGE = 95;

const VAT_PERCENTAGE = 21;

const toNumber = (value) => {
    const number = Number(value);
    return Number.isFinite(number) ? number : 0;
};

/**
 * Sum of all cost items in cents.
 *
 * @param {Array<{amount_per_person: number, quantity: number}>} items
 */
export function sumCostItems(items = []) {
    return (items ?? []).reduce(
        (acc, item) => acc + toNumber(item.amount_per_person) * toNumber(item.quantity),
        0,
    );
}

/**
 * Sum in cents of the cost items that are charged on without a margin percentage.
 */
export function sumCostOutsideMargin(items = []) {
    return sumCostItems((items ?? []).filter((item) => item.outside_margin));
}

/**
 * Sum of the fees and funds in cents.
 *
 * @param {Object.<string, number>} feesAndFunds
 */
export function sumFeesAndFunds(feesAndFunds = {}) {
    return Object.values(feesAndFunds ?? {}).reduce(
        (acc, cents) => acc + toNumber(cents),
        0,
    );
}

/**
 * The fees and funds worth showing, as [key, cents] pairs.
 *
 * @param {Object.<string, number>} feesAndFunds
 */
export function feesAndFundsEntries(feesAndFunds = {}) {
    return Object.entries(feesAndFunds ?? {}).filter(
        ([, cents]) => toNumber(cents) > 0,
    );
}

/**
 * Break the sales price down into its parts.
 *
 * The margin is the sum of three parts. The percentage works on the sales side,
 * over the cost only: 15% margin means cost is 85% of that part. Cost items
 * outside the margin are charged on at cost. A fixed margin per booking and a
 * fee for every adult are added on top. Only the percentage part is rounded.
 * The fees and funds are charged once per booking, on top of the margin, so no
 * margin is made on them.
 */
export function calculateBookingPrice({
    costItems = [],
    marginPercentage = 0,
    marginAmountCents = 0,
    feePerPersonCents = 0,
    adults = 0,
    feesAndFunds = {},
} = {}) {
    const totalCostCents = sumCostItems(costItems);
    const costOutsideMarginCents = sumCostOutsideMargin(costItems);
    const feeTotalCents = toNumber(feePerPersonCents) * toNumber(adults);
    const feesAndFundsTotalCents = sumFeesAndFunds(feesAndFunds);

    const percentagePriceCents = percentagePrice(totalCostCents - costOutsideMarginCents, marginPercentage)
        + costOutsideMarginCents;
    const marginedPriceCents = percentagePriceCents + toNumber(marginAmountCents) + feeTotalCents;

    return {
        totalCostCents,
        costOutsideMarginCents,
        percentageMarginCents: percentagePriceCents - totalCostCents,
        feeTotalCents,
        feesAndFundsTotalCents,
        marginedPriceCents,
        marginCents: marginedPriceCents - totalCostCents,
        calculatedPriceCents: marginedPriceCents + feesAndFundsTotalCents,
    };
}

/**
 * What a sales price comes down to: the price per traveler, the margin that is
 * left of it, the VAT on that margin and the profit after VAT.
 *
 * VAT follows the Dutch travel agency scheme (reisbureauregeling). The margin
 * is the sales price minus the purchases, both including VAT, so the VAT is in
 * it: 21/121 of the margin, and none on a loss. Only the part of the trip
 * within the EU is taxed; the rest has a rate of 0%.
 *
 * The booking fee is the agency's own income, so it belongs to the margin. The
 * funds are passed on. The margin percentage works on the sales side and leaves
 * out the cost outside the margin, like the one the price is calculated with.
 */
export function priceInsights({
    priceCents = 0,
    totalCostCents = 0,
    costOutsideMarginCents = 0,
    feesAndFunds = {},
    travelers = 0,
    euPercentage = 100,
} = {}) {
    const fundsCents = sumFeesAndFunds(feesAndFunds) - toNumber(feesAndFunds?.booking_fee);
    const marginCents = priceCents - fundsCents - totalCostCents;
    const marginBaseCents = priceCents - fundsCents - costOutsideMarginCents;
    const euShare = Math.min(Math.max(toNumber(euPercentage), 0), 100) / 100;
    const vatCents = Math.round((Math.max(marginCents, 0) * euShare * VAT_PERCENTAGE) / (100 + VAT_PERCENTAGE));

    return {
        pricePerPersonCents: travelers > 0 ? Math.round(priceCents / travelers) : null,
        marginCents,
        marginPercentage: marginBaseCents > 0 ? (marginCents / marginBaseCents) * 100 : null,
        vatCents,
        profitCents: marginCents - vatCents,
    };
}

/**
 * The sales price of a booking on a departure of a group trip.
 *
 * It is not built from costs: every traveler pays the price per person of the
 * departure, every single room its supplement, and the fees and funds are
 * charged once. This mirrors Booking::computeDeparturePrice() in PHP.
 */
export function calculateDeparturePrice({
    pricePerPersonCents = 0,
    singleSupplementCents = 0,
    travelers = 0,
    singleRooms = 0,
    feesAndFunds = {},
} = {}) {
    const baseTotalCents = toNumber(pricePerPersonCents) * toNumber(travelers);
    const supplementTotalCents = toNumber(singleSupplementCents) * toNumber(singleRooms);
    const feesAndFundsTotalCents = sumFeesAndFunds(feesAndFunds);

    return {
        baseTotalCents,
        supplementTotalCents,
        feesAndFundsTotalCents,
        calculatedPriceCents: baseTotalCents + supplementTotalCents + feesAndFundsTotalCents,
    };
}

/**
 * The single rooms of a booking on a departure when none are chosen: a traveler
 * on their own gets one. As BookingService::departurePrice() in PHP.
 */
export function defaultSingleRooms(travelers) {
    return toNumber(travelers) === 1 ? 1 : 0;
}

function percentagePrice(totalCostCents, marginPercentage) {
    const clamped = Math.min(
        Math.max(toNumber(marginPercentage), 0),
        MAX_MARGIN_PERCENTAGE,
    );

    return Math.round(totalCostCents / (1 - clamped / 100));
}
