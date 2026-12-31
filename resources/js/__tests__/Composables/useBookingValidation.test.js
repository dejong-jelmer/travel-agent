/**
 * @fileoverview Test suite for useBookingValidation composable
 * Tests validation logic for all booking form steps
 */

import { describe, it, expect, beforeEach, vi } from "vitest";
import { useBookingValidation } from "@/Composables/useBookingValidation.js";

// Mock i18n to return translation keys instead of translated strings
// This makes tests locale-independent and easier to maintain
vi.mock('@/plugins/i18n.js', () => ({
    default: {
        global: {
            t: (key, params) => {
                // Return key with params for testing purposes
                if (params) {
                    return `${key}|${JSON.stringify(params)}`;
                }
                return key;
            }
        }
    }
}));

// Field path constants for consistent test assertions
const FIELD_PATHS = {
    travelers: {
        adult: (index, field) => `travelers.adults.${index}.${field}`,
        child: (index, field) => `travelers.children.${index}.${field}`,
    },
    contact: {
        street: "contact.street",
        houseNumber: "contact.house_number",
        postalCode: "contact.postal_code",
        city: "contact.city",
        email: "contact.email",
        phone: "contact.phone",
    },
};

// Factory functions for creating test data
function createValidTraveler(overrides = {}) {
    return {
        first_name: "Jan",
        last_name: "Jansen",
        birthdate: "01-01-1990",
        nationality: "NL",
        ...overrides,
    };
}

function createValidContact(overrides = {}) {
    return {
        street: "Hoofdstraat",
        house_number: "123",
        postal_code: "1234AB",
        city: "Amsterdam",
        email: "test@example.com",
        phone: "0612345678",
        ...overrides,
    };
}

function createBookingData({ adults = [], children = [], contact = null } = {}) {
    const data = {};

    if (adults.length > 0 || children.length > 0) {
        data.travelers = {};
        if (adults.length > 0) data.travelers.adults = adults;
        if (children.length > 0) data.travelers.children = children;
    }

    if (contact) {
        data.contact = contact;
    }

    return data;
}

describe("useBookingValidation", () => {
    let validator;

    beforeEach(() => {
        validator = useBookingValidation();
    });

    describe("validateTripStep", () => {
        describe("departure_date validation", () => {
            it("should return error when departure_date is missing", () => {
                const bookingData = { departure_date: null };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).toHaveProperty("departure_date");
                expect(errors.departure_date).toBe("validation.errors.missing_departure_date");
            });

            it("should return error when departure_date is undefined", () => {
                const bookingData = {};
                const errors = validator.validateTripStep(bookingData);

                expect(errors).toHaveProperty("departure_date");
                expect(errors.departure_date).toBe("validation.errors.missing_departure_date");
            });

            it("should accept valid departure_date", () => {
                const bookingData = { departure_date: "2025-05-15" };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).toEqual({});
            });
        });

        describe("return_date validation", () => {
            it("should accept when return_date is missing (optional)", () => {
                const bookingData = { departure_date: "2025-05-15" };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).not.toHaveProperty("return_date");
            });

            it("should accept when return_date is null (optional)", () => {
                const bookingData = { departure_date: "2025-05-15", return_date: null };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).not.toHaveProperty("return_date");
            });

            it("should accept when return_date is after departure_date", () => {
                const bookingData = {
                    departure_date: "2025-05-15",
                    return_date: "2025-05-22",
                };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).not.toHaveProperty("return_date");
            });

            it("should return error when return_date equals departure_date", () => {
                const bookingData = {
                    departure_date: "2025-05-15",
                    return_date: "2025-05-15",
                };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).toHaveProperty("return_date");
                expect(errors.return_date).toBe("validation.errors.invalid_return_date");
            });

            it("should return error when return_date is the same day at a later time", () => {
                const bookingData = {
                    departure_date: new Date(2025, 4, 15, 14, 0),
                    return_date: new Date(2025, 4, 15, 14, 1),
                };
                const errors = validator.validateTripStep(bookingData);

                expect(errors.return_date).toBe("validation.errors.invalid_return_date");
            });

            it("should return error when return_date is before departure_date", () => {
                const bookingData = {
                    departure_date: "2025-05-15",
                    return_date: "2025-05-10",
                };
                const errors = validator.validateTripStep(bookingData);

                expect(errors).toHaveProperty("return_date");
                expect(errors.return_date).toBe("validation.errors.invalid_return_date");
            });
        });

        describe("bookingData validation", () => {
            it("should return error when bookingData is null", () => {
                const errors = validator.validateTripStep(null);

                expect(errors).toHaveProperty("trip");
                expect(errors.trip).toBe("validation.errors.missing_booking_data");
            });

            it("should return error when bookingData is undefined", () => {
                const errors = validator.validateTripStep(undefined);

                expect(errors).toHaveProperty("trip");
                expect(errors.trip).toBe("validation.errors.missing_booking_data");
            });
        });
    });

    describe("validateTravelersStep", () => {
        describe("first_name validation", () => {
            it("should return error when first_name is empty", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ first_name: "" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "first_name")]).toContain(
                    "validation.errors.missing"
                );
            });

            it("should return error when first_name is only whitespace", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ first_name: "   " })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "first_name")]).toContain(
                    "validation.errors.missing"
                );
            });

            it("should return error when first_name is too short", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ first_name: "J" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "first_name")]).toContain("validation.errors.too_short");
            });

            it("should return error when first_name is too long", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ first_name: "a".repeat(256) })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "first_name")]).toContain("validation.errors.too_long");
            });

            it("should accept valid first_name", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
            });

            it("should trim whitespace from first_name", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ first_name: "  Jan  " })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
            });
        });

        describe("last_name validation", () => {
            it("should return error when last_name is empty", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ last_name: "" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "last_name")]).toContain(
                    "validation.errors.missing"
                );
            });

            it("should return error when last_name is only whitespace", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ last_name: "   " })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "last_name")]).toContain("validation.errors.missing");
            });

            it("should return error when last_name is too short", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ last_name: "Li" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "last_name")]).toContain("validation.errors.too_short");
            });

            it("should return error when last_name is too long", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ last_name: "a".repeat(256) })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "last_name")]).toContain("validation.errors.too_long");
            });

            it("should accept valid last_name", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
            });

            it("should trim whitespace from last_name", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ last_name: "  Jansen  " })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
            });
        });

        describe("birthdate validation", () => {
            it("should return error when birthdate is missing", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ birthdate: null })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "birthdate"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "birthdate")]).toBe(
                    "validation.errors.invalid_birthdate"
                );
            });

            it("should return error when birthdate is invalid format", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ birthdate: "invalid-date" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "birthdate"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "birthdate")]).toBe("validation.errors.invalid_birthdate");
            });

            it("should accept valid birthdate format", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "birthdate"));
            });
        });

        describe("nationality validation", () => {
            it("should return error when nationality is missing", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ nationality: "" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "nationality"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "nationality")]).toContain(
                    "validation.errors.missing"
                );
            });

            it("should return error when nationality is too short", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler({ nationality: "N" })],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "nationality"));
                expect(errors[FIELD_PATHS.travelers.adult(0, "nationality")]).toContain("validation.errors.too_short");
            });

            it("should accept valid 2-letter nationality code", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "nationality"));
            });
        });

        describe("children travelers", () => {
            it("should validate children traveler fields", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                    children: [
                        createValidTraveler({
                            first_name: "Emma",
                            last_name: "Jansen",
                            birthdate: "20-08-2015",
                        }),
                    ],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toEqual({});
            });

            it("should return errors for invalid children traveler", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                    children: [
                        createValidTraveler({
                            first_name: "",
                            birthdate: "20-08-2015",
                        }),
                    ],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.child(0, "first_name"));
                expect(errors[FIELD_PATHS.travelers.child(0, "first_name")]).toContain("validation.errors.missing");
            });

            it("should validate multiple children travelers", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                    children: [
                        createValidTraveler({
                            first_name: "Emma",
                            birthdate: "20-08-2015",
                        }),
                        createValidTraveler({
                            first_name: "Lucas",
                            birthdate: "15-03-2018",
                        }),
                    ],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toEqual({});
            });
        });

        describe("multiple travelers", () => {
            it("should validate all travelers across different types", () => {
                const bookingData = createBookingData({
                    adults: [
                        createValidTraveler(),
                        createValidTraveler({
                            first_name: "",
                            last_name: "Pietersen",
                            birthdate: "15-05-1985",
                            nationality: "BE"
                        }),
                    ],
                    children: [
                        createValidTraveler({
                            first_name: "Emma",
                            birthdate: "20-08-2015"
                        }),
                    ],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(1, "first_name"));
                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
                expect(errors).not.toHaveProperty(FIELD_PATHS.travelers.child(0, "first_name"));
            });

            it("should return empty errors when all travelers are valid", () => {
                const bookingData = createBookingData({
                    adults: [createValidTraveler()],
                });

                const errors = validator.validateTravelersStep(bookingData);

                expect(errors).toEqual({});
            });
        });

        it("should return error when travelers object is missing", () => {
            const errors = validator.validateTravelersStep({});

            expect(errors).toHaveProperty("travelers");
            expect(errors.travelers).toBe("validation.errors.missing_traveler_data");
        });

        it("should return error when bookingData is null", () => {
            const errors = validator.validateTravelersStep(null);

            expect(errors).toHaveProperty("travelers");
        });
    });

    describe("validateContactStep", () => {
        describe("street validation", () => {
            it("should return error when street is empty", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ street: "" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.street);
                expect(errors[FIELD_PATHS.contact.street]).toContain("validation.errors.missing");
            });

            it("should return error when street is too short", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ street: "AB" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.street);
                expect(errors[FIELD_PATHS.contact.street]).toContain("validation.errors.too_short");
            });

            it("should accept valid street", () => {
                const bookingData = createBookingData({
                    contact: createValidContact(),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.street);
            });
        });

        describe("house_number validation", () => {
            it("should return error when house_number is 0", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ house_number: "0" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.houseNumber);
                expect(errors[FIELD_PATHS.contact.houseNumber]).toBe(
                    "validation.errors.invalid_house_number"
                );
            });

            it("should return error when house_number is negative", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ house_number: "-5" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.houseNumber);
                expect(errors[FIELD_PATHS.contact.houseNumber]).toBe("validation.errors.invalid_house_number");
            });

            it("should return error when house_number is not a number", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ house_number: "abc" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.houseNumber);
                expect(errors[FIELD_PATHS.contact.houseNumber]).toBe("validation.errors.invalid_house_number");
            });

            it("should accept valid house_number", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ house_number: "123" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.houseNumber);
            });

            it("should accept house_number with suffix", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ house_number: "123A" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.houseNumber);
            });
        });

        describe("postal_code validation", () => {
            it("should return error when postal_code is empty", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ postal_code: "" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.postalCode);
                expect(errors[FIELD_PATHS.contact.postalCode]).toContain("validation.errors.missing");
            });

            it("should return error when postal_code is invalid format", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ postal_code: "ABCD" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.postalCode);
                expect(errors[FIELD_PATHS.contact.postalCode]).toContain("validation.errors.invalid_postal_code");
            });

            it("should accept valid Dutch postal code (no space)", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ postal_code: "1234AB" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.postalCode);
            });

            it("should accept valid Dutch postal code (with space)", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ postal_code: "1234 AB" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.postalCode);
            });

            it("should accept valid Belgian postal code", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ postal_code: "1000" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.postalCode);
            });
        });

        describe("city validation", () => {
            it("should return error when city is empty", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ city: "" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.city);
                expect(errors[FIELD_PATHS.contact.city]).toContain("validation.errors.missing");
            });

            it("should return error when city is too short", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ city: "AB" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.city);
                expect(errors[FIELD_PATHS.contact.city]).toContain("validation.errors.too_short");
            });

            it("should accept valid city", () => {
                const bookingData = createBookingData({
                    contact: createValidContact(),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.city);
            });
        });

        describe("email validation", () => {
            it("should return error when email is empty", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.email);
                expect(errors[FIELD_PATHS.contact.email]).toContain("validation.errors.missing");
            });

            it("should return error when email is invalid", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "invalid-email" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.email);
                expect(errors[FIELD_PATHS.contact.email]).toContain("validation.errors.invalid");
            });

            it("should return error when email is missing @", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "testexample.com" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.email);
                expect(errors[FIELD_PATHS.contact.email]).toContain("validation.errors.invalid");
            });

            it("should return error when email is missing domain", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "test@" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.email);
                expect(errors[FIELD_PATHS.contact.email]).toContain("validation.errors.invalid");
            });

            it("should accept valid email", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "test@example.com" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.email);
            });

            it("should accept email containing subdomains", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ email: "test@mail.example.com" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.email);
            });
        });

        describe("phone validation", () => {
            it("should return error when phone is empty", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ phone: "" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.phone);
                expect(errors[FIELD_PATHS.contact.phone]).toContain("validation.errors.missing");
            });

            it("should return error when phone is invalid", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ phone: "123456" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).toHaveProperty(FIELD_PATHS.contact.phone);
                expect(errors[FIELD_PATHS.contact.phone]).toContain("validation.errors.invalid");
            });

            it("should accept valid Dutch mobile (06)", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ phone: "0612345678" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.phone);
            });

            it("should accept valid Dutch mobile (+31)", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ phone: "+31612345678" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.phone);
            });

            it("should accept valid Belgian mobile", () => {
                const bookingData = createBookingData({
                    contact: createValidContact({ phone: "+32412345678" }),
                });

                const errors = validator.validateContactStep(bookingData);

                expect(errors).not.toHaveProperty(FIELD_PATHS.contact.phone);
            });
        });

        it("should return multiple errors when multiple fields are invalid", () => {
            const bookingData = createBookingData({
                contact: createValidContact({
                    street: "",
                    house_number: "-5",
                    postal_code: "invalid",
                    city: "AB",
                    email: "invalid-email",
                    phone: "123",
                }),
            });

            const errors = validator.validateContactStep(bookingData);

            expect(Object.keys(errors).length).toBe(6);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.street);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.houseNumber);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.postalCode);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.city);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.email);
            expect(errors).toHaveProperty(FIELD_PATHS.contact.phone);
        });

        it("should return empty errors when all contact fields are valid", () => {
            const bookingData = createBookingData({
                contact: createValidContact(),
            });

            const errors = validator.validateContactStep(bookingData);

            expect(errors).toEqual({});
        });

        it("should return error when contact object is missing", () => {
            const errors = validator.validateContactStep({});

            expect(errors).toHaveProperty("contact");
            expect(errors.contact).toBe("validation.errors.missing_contact_data");
        });

        it("should return error when bookingData is null", () => {
            const errors = validator.validateContactStep(null);

            expect(errors).toHaveProperty("contact");
            expect(errors.contact).toBe("validation.errors.missing_contact_data");
        });
    });

    describe("validateOverviewStep", () => {
        describe("has_confirmed validation", () => {
            it("should return error when has_confirmed is false", () => {
                const bookingData = {
                    has_confirmed: false,
                    has_accepted_conditions: true,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).toHaveProperty("has_confirmed");
                expect(errors.has_confirmed).toBe("validation.errors.missing_confirmation");
            });

            it("should accept when has_confirmed is true", () => {
                const bookingData = {
                    has_confirmed: true,
                    has_accepted_conditions: true,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).not.toHaveProperty("has_confirmed");
            });
        });

        describe("has_accepted_conditions validation", () => {
            it("should return error when has_accepted_conditions is false", () => {
                const bookingData = {
                    has_confirmed: true,
                    has_accepted_conditions: false,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).toHaveProperty("has_accepted_conditions");
                expect(errors.has_accepted_conditions).toBe(
                    "validation.errors.missing_accepted_conditions"
                );
            });

            it("should accept when has_accepted_conditions is true", () => {
                const bookingData = {
                    has_confirmed: true,
                    has_accepted_conditions: true,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).not.toHaveProperty("has_accepted_conditions");
            });
        });

        describe("combined validation", () => {
            it("should return multiple errors when both are false", () => {
                const bookingData = {
                    has_confirmed: false,
                    has_accepted_conditions: false,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).toHaveProperty("has_confirmed");
                expect(errors).toHaveProperty("has_accepted_conditions");
                expect(Object.keys(errors).length).toBe(2);
            });

            it("should return empty errors when both are accepted", () => {
                const bookingData = {
                    has_confirmed: true,
                    has_accepted_conditions: true,
                };

                const errors = validator.validateOverviewStep(bookingData);

                expect(errors).toEqual({});
            });
        });

        describe("bookingData validation", () => {
            it("should return error when bookingData is null", () => {
                const errors = validator.validateOverviewStep(null);

                expect(errors).toHaveProperty("overview");
                expect(errors.overview).toBe("validation.errors.missing_booking_data");
            });

            it("should return error when bookingData is undefined", () => {
                const errors = validator.validateOverviewStep(undefined);

                expect(errors).toHaveProperty("overview");
                expect(errors.overview).toBe("validation.errors.missing_booking_data");
            });
        });
    });

    describe("edge cases and defensive programming", () => {
        it("should handle null values gracefully", () => {
            const bookingData = createBookingData({
                adults: [createValidTraveler({
                    first_name: null,
                    last_name: null,
                    birthdate: null,
                    nationality: null,
                })],
            });

            const errors = validator.validateTravelersStep(bookingData);

            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "birthdate"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "nationality"));
        });

        it("should handle undefined values gracefully", () => {
            const bookingData = createBookingData({
                adults: [createValidTraveler({
                    first_name: undefined,
                    last_name: undefined,
                    birthdate: undefined,
                    nationality: undefined,
                })],
            });

            const errors = validator.validateTravelersStep(bookingData);

            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "first_name"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "last_name"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "birthdate"));
            expect(errors).toHaveProperty(FIELD_PATHS.travelers.adult(0, "nationality"));
        });

        it("should trim whitespace before validation", () => {
            const bookingData = createBookingData({
                contact: createValidContact({
                    street: "  Hoofdstraat  ",
                    house_number: "123",
                    postal_code: "  1234AB  ",
                    city: "  Amsterdam  ",
                    email: "  test@example.com  ",
                    phone: "  0612345678  ",
                }),
            });

            const errors = validator.validateContactStep(bookingData);

            expect(errors).toEqual({});
        });
    });
});

describe("validation of a group booking", () => {
    const { validateTripStep, validatePriceStep } = useBookingValidation();

    const form = (attributes = {}) => ({
        trip: { id: 1, format: "group" },
        departure_id: 7,
        departure: { id: 7, available_seats: 4, price_per_person: 120000, single_supplement: 15000 },
        participants: { adults: 2, children: 1 },
        single_rooms: null,
        final_price: null,
        cost_items: [{ category: "train", label: "", amount_per_person: null, quantity: 2 }],
        margin_percentage: 15,
        ...attributes,
    });

    it("needs a departure instead of a date", () => {
        expect(validateTripStep(form({ departure_id: null, departure: null, departure_date: null }))).toHaveProperty("departure_id");
        expect(validateTripStep(form())).toEqual({});
    });

    it("cannot book more travelers than there are places left", () => {
        const errors = validateTripStep(form({ participants: { adults: 4, children: 1 } }));

        expect(errors.participants).toBe('validation.errors.not_enough_seats|{"available":4,"requested":5}');
        expect(validateTripStep(form({ participants: { adults: 4, children: 0 } }))).toEqual({});
    });

    it("skips the cost items and the margin in the price step", () => {
        expect(validatePriceStep(form())).toEqual({});
    });

    it("limits the single rooms to one per adult", () => {
        expect(validatePriceStep(form({ single_rooms: 3 }))).toHaveProperty("single_rooms");
        expect(validatePriceStep(form({ single_rooms: 2 }))).toEqual({});
        expect(validatePriceStep(form({ single_rooms: -1 }))).toHaveProperty("single_rooms");
    });

    it("refuses a departure without a price and a negative final price", () => {
        expect(validatePriceStep(form({ departure: { ...form().departure, price_per_person: null } }))).toHaveProperty("departure_id");
        expect(validatePriceStep(form({ final_price: -5 }))).toHaveProperty("final_price");
    });

    it("still validates an individual booking as before", () => {
        const individual = form({ trip: { format: "individual" }, departure_id: null, departure: null, departure_date: null });

        expect(validateTripStep(individual)).toHaveProperty("departure_date");
        expect(validatePriceStep(individual)).toHaveProperty("cost_items.0.label");
    });
});
