// Composables/useBooking.js
import { watch, reactive, readonly, computed } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";

const DEFAULT_MARGIN_BASIS_POINTS = 1500;

const createCostItem = (data = {}) => ({
    category: data.category || "train",
    label: data.label || "",
    // Stored in euros for input convenience; converted to cents on submit.
    amount_per_person:
        data.amount_per_person != null ? data.amount_per_person / 100 : null,
    quantity: data.quantity ?? 2,
    outside_margin: data.outside_margin ?? false,
});

// Constants buiten state
export const BOOKING_CONSTRAINTS = readonly({
    maxFutureYears: 1,

    get maxDate() {
        const date = new Date();
        date.setFullYear(date.getFullYear() + this.maxFutureYears);
        return date;
    },
});

const createTraveler = (data = {}) => {
    return reactive({
        ...(data.id && {id: data.id}),
        first_name: data.first_name || "",
        last_name: data.last_name || "",
        birthdate: data.birthdate_formatted || null,
        nationality: data.nationality || "",
        special_requests: data.special_requests || null,
        special_requests_consent: data.special_requests_consent || false,
        get full_name() {
            return `${this.first_name} ${this.last_name}`.trim();
        },
    });
};

// The day a booking or quote has, at midnight here: the calendar shows that day and the pages send it
const createDate = (date) =>
    date ? new Date(`${date.slice(0, 10)}T00:00:00`) : null;

export function useBooking(trip, db_booking, main_booker_index = 0) {
    if (!trip) {
        console.warn("useBooking: trip parameter is required");
    }

    // Sanitize DB data
    const adults =
        db_booking?.travelers
            ?.filter((tr) => tr.type === "adult")
            ?.map(createTraveler) ?? [];

    const children =
        db_booking?.travelers
            ?.filter((tr) => tr.type === "child")
            ?.map(createTraveler) ?? [];

    const defaultMargin =
        usePage().props.default_margin_basis_points ??
        DEFAULT_MARGIN_BASIS_POINTS;

    const costItems = (db_booking?.cost_items?.length
        ? db_booking.cost_items.map(createCostItem)
        : [createCostItem()]);

    const initialMarginBp =
        db_booking?.margin_basis_points ?? defaultMargin;

    // A new booking starts with the amounts from the settings. An existing
    // booking, or the quote a new one is made from, keeps its own, where empty
    // means none.
    const initialMarginAmount = db_booking
        ? db_booking.margin_amount
        : usePage().props.default_margin_amount;
    const initialFeePerPerson = db_booking
        ? db_booking.fee_per_person
        : usePage().props.default_fee_per_person;

    // A booking on a departure of a group trip keeps the price it was made at
    const departure = db_booking?.departure
        ? {
            id: db_booking.departure.id,
            departs_on: db_booking.departure.departs_on?.slice(0, 10),
            returns_on: db_booking.departure.returns_on?.slice(0, 10),
            available_seats: null,
            price_per_person: db_booking.price_per_person,
            single_supplement: db_booking.single_supplement,
        }
        : null;

    const booking = useForm({
        trip: trip || null,
        // Group trips only: the departure the booking is on. `departure` holds what the form shows of it and is
        // not submitted; an empty single_rooms means the default for the number of travelers.
        departure_id: db_booking?.departure_id ?? null,
        departure,
        single_rooms: db_booking?.single_rooms ?? null,
        // The request this booking is made from, which is linked to it on save
        trip_request_id: null,
        // The quote this booking is made from, which brings its fees and funds and is linked to it on save
        price_calculation_id: null,
        status: db_booking?.status || null,
        payment_status: db_booking?.payment_status || null,
        participants: {
            adults: adults.length || 2,
            children: children.length || 0,
        },
        departure_date: createDate(db_booking?.departure_date),
        return_date: createDate(db_booking?.return_date),
        travelers: {
            adults,
            children,
        },
        contact: {
            street: db_booking?.contact?.street || "",
            house_number: db_booking?.contact?.house_number || null,
            addition: db_booking?.contact?.addition || "",
            postal_code: db_booking?.contact?.postal_code || "",
            city: db_booking?.contact?.city || "",
            email: db_booking?.contact?.email || "",
            phone: db_booking?.contact?.phone || "",
        },
        main_booker: Math.max(
            0,
            Math.min(main_booker_index, adults.length - 1)
        ),
        internal_notes: db_booking?.internal_notes || "",
        cost_items: costItems,
        margin_percentage: initialMarginBp / 100,
        // Stored in euros; converted to cents on submit.
        margin_amount:
            initialMarginAmount != null ? initialMarginAmount / 100 : null,
        fee_per_person:
            initialFeePerPerson != null ? initialFeePerPerson / 100 : null,
        final_price:
            db_booking?.final_price != null
                ? db_booking.final_price / 100
                : null,
        has_confirmed: false,
        has_accepted_conditions: false,
    });

    // Helper: Clear alle errors voor travelers boven een bepaalde index
    function clearErrorsAboveIndex(type, maxIndex) {
        const prefix = `travelers.${type}.`;
        const errorKeys = Object.keys(booking.errors).filter((key) => {
            if (!key.startsWith(prefix)) return false;

            const match = key.match(/^travelers\.(adults|children)\.(\d+)\./);
            if (match) {
                const index = parseInt(match[2], 10);
                return index >= maxIndex;
            }
            return false;
        });

        errorKeys.forEach((key) => booking.clearErrors(key));
    }

    function syncTravelers(type, targetCount) {
        const currentList = booking.travelers[type];
        const currentCount = currentList.length;

        if (targetCount > currentCount) {
            const newTravelers = Array(targetCount - currentCount)
                .fill(null)
                .map(() => createTraveler());
            currentList.push(...newTravelers);
        } else if (targetCount < currentCount) {
            // Clear errors for travelers that are going to be removed
            clearErrorsAboveIndex(type, targetCount);
            // Remove travelers
            currentList.splice(targetCount);
        }
    }

    // Sync travelers when participant counts change
    watch(
        () => [booking.participants.adults, booking.participants.children],
        ([adultsCount, childrenCount]) => {
            try {
                syncTravelers("adults", adultsCount);
                syncTravelers("children", childrenCount);
            } catch (error) {
                console.error("Failed to sync travelers:", error);
            }
        },
        { immediate: true }
    );

    // Adjust main_booker when adults list changes
    watch(
        () => booking.travelers.adults.length,
        (newLength) => {
            if (newLength > 0) {
                booking.main_booker = Math.min(
                    booking.main_booker,
                    newLength - 1
                );
            } else {
                booking.main_booker = 0;
            }
        }
    );

    // Reset confirmation on errors
    watch(
        () => booking.hasErrors,
        (hasErrors) => {
            if (hasErrors) {
                booking.has_confirmed = false;
                booking.has_accepted_conditions = false;
            }
        }
    );

    // Auto-cleanup stale errors when travelers are removed
    watch(
        () => [booking.travelers.adults.length, booking.travelers.children.length],
        () => {
            const currentErrors = Object.keys(booking.errors);

            currentErrors.forEach(errorKey => {
                const travelerMatch = errorKey.match(/^travelers\.(adults|children)\.(\d+)\./);

                if (travelerMatch) {
                    const [, type, indexStr] = travelerMatch;
                    const index = parseInt(indexStr, 10);

                    if (!booking.travelers[type]?.[index]) {
                        booking.clearErrors(errorKey);
                    }
                }
            });
        }
    );

    const page = usePage();

    const constraints = computed(() => {
        const seasonEnd = page.props.settings?.booking_season_end || null;
        let maxDate;
        if (seasonEnd) {
            maxDate = new Date(seasonEnd + 'T00:00:00');
        } else {
            const d = new Date();
            d.setFullYear(d.getFullYear() + 1);
            maxDate = d;
        }

        const advanceDays = trip?.min_advance_days ?? 0;
        const minDate = new Date();
        if (advanceDays > 0) minDate.setDate(minDate.getDate() + advanceDays);

        return { minDate, maxDate };
    });

    const disabledDates = computed(() => {
        const blocked = trip?.blocked_dates;
        if (!blocked) return null;

        const dates = blocked.dates ?? [];
        const weekdays = (blocked.weekdays ?? []).map(Number);

        if (!dates.length && !weekdays.length) return null;

        return (date) => {
            const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());

            if (weekdays.length && weekdays.includes(d.getDay())) {
                return true;
            }

            return dates.some((entry) => {
                if (typeof entry === 'string') {
                    const blockedDate = new Date(entry + 'T00:00:00');
                    return d.getTime() === blockedDate.getTime();
                }

                if (entry.start && entry.end) {
                    const start = new Date(entry.start + 'T00:00:00');
                    const end = new Date(entry.end + 'T00:00:00');
                    return d >= start && d <= end;
                }

                return false;
            });
        };
    });

    // Auto-select first available date when no departure_date is set. A group trip has no free dates: its
    // dates come from the departure that is picked.
    if (!booking.departure_date && trip?.format !== 'group') {
        const isDisabled = disabledDates.value;
        const { minDate, maxDate } = constraints.value;
        const candidate = new Date(minDate);
        const limit = maxDate || new Date(minDate.getFullYear() + 1, minDate.getMonth(), minDate.getDate());

        const maxIterations = 365;
        let i = 0;
        while (candidate <= limit && i++ < maxIterations) {
            if (!isDisabled || !isDisabled(candidate)) {
                booking.departure_date = new Date(candidate);
                break;
            }
            candidate.setDate(candidate.getDate() + 1);
        }
    }

    return {
        booking,
        constraints,
        disabledDates,
    };
}
