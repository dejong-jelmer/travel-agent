<?php

return [
    // Page titles
    'title_index' => 'Calculations',
    'title_edit' => 'Calculation',
    'title_quote' => 'Quote',

    // Flash messages
    'saved' => 'Calculation ":title" is saved.',
    'deleted' => 'Calculation ":title" is deleted.',
    'quote_saved' => 'The quote is saved.',

    // Why a quote cannot become a booking
    'booking_refusal' => [
        'has_booking' => 'A booking has already been made from this quote or its request.',
        'no_trip' => 'This quote is not for a trip. Choose one in the calculation to turn the quote into a booking.',
        'group_trip' => 'This quote is for a group trip, which is booked on a departure, at the price of that departure.',
        'too_many_travelers' => 'This quote is for :travelers travelers and a booking can have at most :max.',
        'departure_date' => 'The departure date of this quote cannot be booked: it has passed, is after the end of the booking season or is blocked on the trip.',
    ],

    'validation' => [
        'adults' => 'Enter the number of adults, at least 1.',
        'children' => 'Enter the number of children, or 0.',
        'label' => 'Enter a description of at most 255 characters.',
        'amount' => 'Enter a valid amount.',
        'quantity' => 'Enter a valid quantity.',
        'margin_percentage' => 'Enter a margin from 0 to 95%.',
        'eu_percentage' => 'Enter a percentage from 0 to 100.',
        'title' => 'Enter a title of at most 255 characters.',
        'trip' => 'This trip no longer exists. Choose another one.',
        'trip_request' => 'This request no longer exists. Choose another one.',
    ],

    'quote_validation' => [
        'customer_name' => 'Enter a name of at most 255 characters.',
        'trip_name' => 'Enter the name of the trip, at most 255 characters.',
        'departure_date' => 'Choose a departure date from today.',
        'return_date' => 'Choose a return date on or after the departure date.',
        'inclusions' => 'Enter what is included, at most 5000 characters.',
        'valid_until' => 'Choose a date from today, no later than the departure date.',
    ],
];
