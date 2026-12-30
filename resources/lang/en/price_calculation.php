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
