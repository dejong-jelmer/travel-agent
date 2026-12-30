import { describe, it, expect } from "vitest";
import { parseAmount } from "@/Support/money.js";

describe("parseAmount", () => {
    it.each([
        ["423,6", 423.6],
        ["423.60", 423.6],
        ["130", 130],
        [",50", 0.5],
        [" € 423,60 ", 423.6],
        // While typing
        ["423,", 423],
    ])("reads %j with a comma or a point as the decimal mark", (text, amount) => {
        expect(parseAmount(text)).toBe(amount);
    });

    it.each([
        ["1.012,60", 1012.6],
        ["1,012.60", 1012.6],
        ["1.012", 1012],
        ["1,012", 1012],
        ["1 012,60", 1012.6],
        ["1.234.567,89", 1234567.89],
    ])("reads the thousands in %j", (text, amount) => {
        expect(parseAmount(text)).toBe(amount);
    });

    it.each(["abc", ",", "-5", "1.2345", "0,125", "1.012.60", "12,3,4", "1e3"])("does not guess at %j", (text) => {
        expect(parseAmount(text)).toBeNaN();
    });

    it("keeps an empty field empty", () => {
        expect(parseAmount("")).toBe("");
        expect(parseAmount("  ")).toBe("");
    });
});
