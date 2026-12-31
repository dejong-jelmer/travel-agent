<?php

return [
    // Page titles
    'title_index' => 'Berekeningen',
    'title_edit' => 'Berekening',
    'title_quote' => 'Offerte',

    // Flash messages
    'saved' => 'Berekening ":title" is opgeslagen.',
    'deleted' => 'Berekening ":title" is verwijderd.',
    'quote_saved' => 'De offerte is opgeslagen.',

    // Why a quote cannot become a booking
    'booking_refusal' => [
        'has_booking' => 'Van deze offerte of de bijbehorende aanvraag is al een boeking gemaakt.',
        'no_trip' => 'Deze offerte hoort niet bij een reis. Kies er een in de berekening om de offerte om te zetten naar een boeking.',
        'group_trip' => 'Deze offerte is voor een groepsreis. Die boek je op een vertrek, met de prijs van dat vertrek.',
        'too_many_travelers' => 'Deze offerte is voor :travelers reizigers en een boeking kan er maximaal :max hebben.',
        'departure_date' => 'De vertrekdatum van deze offerte is niet te boeken: die is al geweest, valt na het einde van het boekingsseizoen of is geblokkeerd bij de reis.',
    ],

    'validation' => [
        'adults' => 'Voer het aantal volwassenen in, minimaal 1.',
        'children' => 'Voer het aantal kinderen in, of 0.',
        'label' => 'Voer een omschrijving in van maximaal 255 tekens.',
        'amount' => 'Voer een geldig bedrag in.',
        'quantity' => 'Voer een geldig aantal in.',
        'margin_percentage' => 'Voer een marge in van 0 tot en met 95%.',
        'eu_percentage' => 'Voer een percentage in van 0 tot en met 100.',
        'title' => 'Voer een titel in van maximaal 255 tekens.',
        'trip' => 'Deze reis bestaat niet meer. Kies een andere.',
        'trip_request' => 'Deze aanvraag bestaat niet meer. Kies een andere.',
    ],

    'quote_validation' => [
        'customer_name' => 'Voer een naam in van maximaal 255 tekens.',
        'trip_name' => 'Voer de naam van de reis in, maximaal 255 tekens.',
        'departure_date' => 'Kies een vertrekdatum vanaf vandaag.',
        'return_date' => 'Kies een terugkomstdatum op of na de vertrekdatum.',
        'inclusions' => 'Voer in wat er is inbegrepen, maximaal 5000 tekens.',
        'valid_until' => 'Kies een datum vanaf vandaag, uiterlijk de vertrekdatum.',
    ],
];
