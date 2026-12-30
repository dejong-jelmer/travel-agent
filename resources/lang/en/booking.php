<?php

return [
    // Page titles (Admin)
    'title_index' => 'Bookings',
    'title_show' => 'Booking details',
    'title_edit' => 'Edit booking',
    'title_create' => 'Create booking',
    'title_price_calculator' => 'Price calculator',

    // Page titles (Frontend)
    'title_received' => 'Booking received',

    // Flash messages
    'created' => 'Your booking was successful! You will receive a confirmation email with more details about your upcoming trip.',
    'updated' => 'Booking :reference has been successfully updated.',
    'deleted' => 'Booking :reference has been deleted.',
    'error' => [
        'no_prices_available' => 'There are no prices available for this trip. Please try again later.',
        'request_has_booking' => 'This request already has a booking. View the linked booking.',
        'request_missing' => 'This request no longer exists.',
        'create_failed' => 'Something went wrong while creating your booking. Please try again later.',
    ],

    // Status
    'status' => [
        'new' => 'New',
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'canceled' => 'Canceled',
        'completed' => 'Completed',
    ],
    'payment_status' => [
        'pending' => 'Pending',
        'partial_paid' => 'Partially paid',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
        'partially_refunded' => 'Partially refunded',
        'failed' => 'Failed',
    ],

    'cost_category' => [
        'train' => 'Train',
        'accommodation' => 'Accommodation + breakfast',
        'transfer' => 'Transfer',
        'ticket' => 'Tickets',
        'extra' => 'Other',
    ],
];
