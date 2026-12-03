import { describe, it, expect, vi } from "vitest";
import { decodeEmail } from "@/Composables/useAntiSpamLinks.js";

// The anti-spam form of AntiSpamEmailService::forMailtoLink(): "domain!tld!local", reversed, as hex
const encode = (local, domain, tld) => [...`${domain}!${tld}!${local}`].reverse()
    .map((character) => character.charCodeAt(0).toString(16).padStart(2, "0")).join("");

describe("decodeEmail", () => {
    it("decodes the anti-spam form of an address", () => {
        expect(decodeEmail(encode("info", "omdatwereizen", "nl"))).toBe("info@omdatwereizen.nl");
    });

    it("gives null for a value that does not decode to an address", () => {
        vi.spyOn(console, "error").mockImplementation(() => {});

        // "abc" in hex: no separators, so no address
        expect(decodeEmail("616263")).toBeNull();
        expect(decodeEmail("zz")).toBeNull();
    });
});
