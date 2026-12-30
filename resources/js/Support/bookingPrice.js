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
