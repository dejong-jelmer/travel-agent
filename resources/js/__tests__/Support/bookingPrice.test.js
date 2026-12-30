/**
 * @fileoverview Runs the shared price vectors against the JS implementation.
 *
 * The same vectors run against Booking::computeCalculatedPrice() in
 * tests/Unit/BookingPriceVectorsTest.php. If you change the formula here
 * without changing it there, that test fails — and the other way around.
 */

import { describe, it, expect } from "vitest";
import { calculateBookingPrice, priceInsights } from "@/Support/bookingPrice.js";
import fixture from "../../../../tests/fixtures/booking-price-vectors.json";

describe("calculateBookingPrice — shared vectors", () => {
    it.each(fixture.vectors.map((vector) => [vector.name, vector]))(
        "%s",
        (_name, vector) => {
            const result = calculateBookingPrice({
                costItems: vector.cost_items,
                marginPercentage: vector.margin_percentage,
                marginAmountCents: vector.margin_amount ?? 0,
                feePerPersonCents: vector.fee_per_person ?? 0,
                adults: vector.adults,
                feesAndFunds: vector.fees_and_funds,
            });

            expect(result.totalCostCents).toBe(vector.expected.total_cost);
            expect(result.feesAndFundsTotalCents).toBe(
                vector.expected.fees_and_funds_total,
            );
            expect(result.marginedPriceCents).toBe(
                vector.expected.margined_price,
            );
            expect(result.calculatedPriceCents).toBe(
                vector.expected.calculated_price,
            );
        },
    );
});

describe("calculateBookingPrice — defaults", () => {
    it("returns zeroes for an empty booking", () => {
        const result = calculateBookingPrice();

        expect(result.totalCostCents).toBe(0);
        expect(result.calculatedPriceCents).toBe(0);
    });

    it("ignores cost items with unusable numbers", () => {
        const result = calculateBookingPrice({
            costItems: [
                { amount_per_person: 1000, quantity: 2 },
                { amount_per_person: null, quantity: 2 },
                { amount_per_person: 500, quantity: undefined },
            ],
            marginPercentage: 0,
        });

        expect(result.totalCostCents).toBe(2000);
    });

    it("clamps the margin percentage to the allowed range", () => {
        const above = calculateBookingPrice({
            costItems: [{ amount_per_person: 10000, quantity: 1 }],
            marginPercentage: 130,
        });
        const capped = calculateBookingPrice({
            costItems: [{ amount_per_person: 10000, quantity: 1 }],
            marginPercentage: 95,
        });

        expect(above.calculatedPriceCents).toBe(capped.calculatedPriceCents);
    });
});

describe("priceInsights — VAT on the margin", () => {
    // The two examples of the Belastingdienst: 868 and 114 euros, rounded to whole euros there
    it.each([
        [2500000, 2000000, 86777],
        [245500, 180000, 11368],
    ])("price %i with cost %i has %i VAT", (priceCents, totalCostCents, vatCents) => {
        const insights = priceInsights({ priceCents, totalCostCents });

        expect(insights.vatCents).toBe(vatCents);
        expect(insights.profitCents).toBe(priceCents - totalCostCents - vatCents);
    });

    it("splits the margin of a trip partly outside the EU", () => {
        expect(priceInsights({ priceCents: 24200, totalCostCents: 12100, euPercentage: 50 }).vatCents).toBe(1050);
    });

    it("leaves the funds and the cost outside the margin out of the margin percentage", () => {
        const insights = priceInsights({
            priceCents: 111000,
            totalCostCents: 90000,
            costOutsideMarginCents: 10000,
            feesAndFunds: { guarantee_fund: 1000 },
        });

        expect(insights.marginCents).toBe(20000);
        expect(insights.marginPercentage).toBeCloseTo(20);
    });
});
