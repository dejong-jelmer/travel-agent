<?php

namespace App\Helpers;

class Breadcrumbs
{
    public const TRIP_LABEL = ['label' => 'trip.title_index'];

    public const TRIP_ROUTE = ['route' => 'admin.trips.index'];

    public const DASH_LABEL = ['label' => 'dashboard.title'];

    public const DASH_ROUTE = ['route' => 'admin.dashboard'];

    public const DEST_LABEL = ['label' => 'destination.title_index'];

    public const DEST_ROUTE = ['route' => 'admin.destinations.index'];

    public const BOOKING_LABEL = ['label' => 'booking.title_index'];

    public const BOOKING_ROUTE = ['route' => 'admin.bookings.index'];

    public const SUBSCRIBER_LABEL = ['label' => 'newsletter.subscriber.title_index'];

    public const SUBSCRIBER_ROUTE = ['route' => 'admin.newsletter.subscribers.index'];

    public const CAMPAIGN_LABEL = ['label' => 'newsletter.campaign.title_index'];

    public const CAMPAIGN_ROUTE = ['route' => 'admin.newsletter.campaigns.index'];

    public static function generate(): array
    {
        $routeName = request()->route()?->getName();

        return match ($routeName) {
            // Trips
            'admin.trips.index' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::TRIP_LABEL), 'route' => null],
            ],

            'admin.trips.show' => self::tripShow(),

            'admin.trips.create' => [
                self::dashboardCrumb(),
                self::tripCrumb(),
                ['label' => __('trip.title_create'), 'route' => null],
            ],

            'admin.trips.edit' => self::tripEdit(),

            // Itineraries (nested under trip)
            'admin.trips.itineraries.index' => self::tripItinerariesIndex(),

            'admin.trips.itineraries.create' => [
                ...self::tripItinerariesIndex(),
                ['label' => __('itinerary.title_create'), 'route' => null],
            ],

            // Departures (nested under trip)
            'admin.trips.departures.index' => [
                self::dashboardCrumb(),
                self::tripCrumb(),
                // The slug, not the trip itself: the trail is sent to the page, which would serialize the whole trip
                ['label' => request()->route('trip')->name ?? __('trip.title_show'), 'route' => 'admin.trips.show', 'params' => [request()->route('trip')->slug]],
                ['label' => __('departure.title_index'), 'route' => null],
            ],

            // Departures (all trips)
            'admin.departures.index' => [
                self::dashboardCrumb(),
                ['label' => __('departure.title_index'), 'route' => null],
            ],
            'admin.departures.show' => [
                self::dashboardCrumb(),
                ['label' => __('departure.title_index'), 'route' => 'admin.departures.index'],
                ['label' => __('departure.title_show'), 'route' => null],
            ],

            // Itinerary edit (unnested route)
            'admin.itineraries.edit' => self::itineraryEdit(),

            // Booking
            'admin.bookings.index' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::BOOKING_LABEL), 'route' => null],
            ],

            'admin.bookings.show' => self::bookingShow(),
            'admin.bookings.edit' => self::bookingEdit(),

            // Price calculations
            'admin.price-calculations.index' => [
                self::dashboardCrumb(),
                ['label' => __('price_calculation.title_index'), 'route' => null],
            ],
            'admin.price-calculations.edit' => [
                self::dashboardCrumb(),
                ['label' => __('price_calculation.title_index'), 'route' => 'admin.price-calculations.index'],
                ['label' => __('price_calculation.title_edit'), 'route' => null],
            ],
            'admin.price-calculations.quote.edit' => [
                self::dashboardCrumb(),
                ['label' => __('price_calculation.title_index'), 'route' => 'admin.price-calculations.index'],
                ['label' => __('price_calculation.title_edit'), 'route' => 'admin.price-calculations.edit', 'params' => [request()->route('price_calculation')]],
                ['label' => __('price_calculation.title_quote'), 'route' => null],
            ],
            'admin.price-calculator' => [
                self::dashboardCrumb(),
                ['label' => __('price_calculation.title_index'), 'route' => 'admin.price-calculations.index'],
                ['label' => __('booking.title_price_calculator'), 'route' => null],
            ],

            // Destination
            'admin.destinations.index' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::DEST_LABEL), 'route' => null],
            ],
            'admin.destinations.create' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::DEST_LABEL), ...self::DEST_ROUTE],
                ['label' => __('destination.title_create'), 'route' => null],
            ],

            // Newsletter subscriber
            'admin.newsletter.subscribers.index' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::SUBSCRIBER_LABEL), ...self::SUBSCRIBER_ROUTE],
            ],
            'admin.newsletter.subscribers.create' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::SUBSCRIBER_LABEL), ...self::SUBSCRIBER_ROUTE],
                ['label' => __('newsletter.subscriber.title_create'), 'route' => null],
            ],

            // Newsletter campaign
            'admin.newsletter.campaigns.index' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::CAMPAIGN_LABEL), ...self::CAMPAIGN_ROUTE],
            ],
            'admin.newsletter.campaigns.create' => [
                self::dashboardCrumb(),
                [...self::translateLabel(self::CAMPAIGN_LABEL), ...self::CAMPAIGN_ROUTE],
                ['label' => __('newsletter.campaign.title_create'), 'route' => null],
            ],

            default => [],
        };
    }

    protected static function tripShow(): array
    {
        $trip = request()->route('trip');

        return [
            self::dashboardCrumb(),
            self::tripCrumb(),
            ['label' => $trip->name ?? __('trip.title_show'), 'route' => null],
        ];
    }

    protected static function tripEdit(): array
    {
        $trip = request()->route('trip');

        return [
            self::dashboardCrumb(),
            self::tripCrumb(),
            ['label' => $trip->name ?? __('trip.title_show'), 'route' => 'admin.trips.show', 'params' => [$trip]],
            ['label' => __('trip.title_edit'), 'route' => null],
        ];
    }

    protected static function bookingShow(): array
    {
        return [
            self::dashboardCrumb(),
            [...self::translateLabel(self::BOOKING_LABEL), ...self::BOOKING_ROUTE],
            ['label' => __('booking.title_show'), 'route' => null],
        ];
    }

    protected static function bookingEdit(): array
    {
        $booking = request()->route('booking');

        return [
            self::dashboardCrumb(),
            [...self::translateLabel(self::BOOKING_LABEL), ...self::BOOKING_ROUTE],
            ['label' => __('booking.title_show'), 'route' => 'admin.bookings.show', 'params' => [$booking]],
            ['label' => __('booking.title_edit'), 'route' => null],
        ];
    }

    protected static function tripItinerariesIndex(): array
    {
        $trip = request()->route('trip');

        return [
            self::dashboardCrumb(),
            self::tripCrumb(),
            ['label' => $trip->name ?? __('trip.title_show'), 'route' => 'admin.trips.show', 'params' => [$trip]],
            ['label' => __('itinerary.title_index'), 'route' => 'admin.trips.itineraries.index', 'params' => [$trip]],
        ];
    }

    protected static function itineraryEdit(): array
    {
        $itinerary = request()->route('itinerary');
        $trip = $itinerary?->trip;

        return [
            self::dashboardCrumb(),
            self::tripCrumb(),
            ['label' => $trip->name ?? __('trip.title_show'), 'route' => 'admin.trips.show', 'params' => [$trip]],
            ['label' => __('itinerary.title_index'), 'route' => 'admin.trips.itineraries.index', 'params' => [$trip]],
            ['label' => __('itinerary.title_edit'), 'route' => null],
        ];
    }

    private static function dashboardCrumb(): array
    {
        return [...self::translateLabel(self::DASH_LABEL), ...self::DASH_ROUTE];
    }

    private static function tripCrumb(): array
    {
        return [...self::translateLabel(self::TRIP_LABEL), ...self::TRIP_ROUTE];
    }

    private static function translateLabel(array $label): array
    {
        if (isset($label['label'])) {
            $label['label'] = __($label['label']);
        }

        return $label;
    }
}
