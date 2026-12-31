<?php

return [
    // Page titles (Admin)
    'title_index' => 'Boekingen',
    'title_show' => 'Boeking details',
    'title_edit' => 'Boeking bewerken',
    'title_create' => 'Boeking aanmaken',
    'title_price_calculator' => 'Prijscalculator',

    // Page titles (Frontend)
    'title_received' => 'Boeking ontvangen',

    // Flash messages
    'created' => 'Nieuwe boeking is succesvol aangemaakt.',
    'updated' => 'Boeking :reference is succesvol aangepast.',
    'deleted' => 'Boeking :reference is verwijderd.',

    'error' => [
        'no_prices_available' => 'Er zijn geen prijzen beschikbaar voor deze reis. Probeer het later opnieuw.',
        'request_has_booking' => 'Deze aanvraag heeft al een boeking. Bekijk de gekoppelde boeking.',
        'request_missing' => 'Deze aanvraag bestaat niet meer.',
        'create_failed' => 'Er is iets misgegaan bij het aanmaken van je boeking. Probeer het later opnieuw.',
    ],

    // Status
    'status' => [
        'new' => 'Nieuw',
        'pending' => 'In afwachting',
        'confirmed' => 'Bevestigd',
        'canceled' => 'Geannuleerd',
        'completed' => 'Voltooid',
    ],
    'payment_status' => [
        'pending' => 'In afwachting',
        'partial_paid' => 'Gedeeltelijk betaald',
        'paid' => 'Betaald',
        'refunded' => 'Terugbetaald',
        'partially_refunded' => 'Gedeeltelijk terugbetaald',
        'failed' => 'Mislukt',
    ],

    'cost_category' => [
        'train' => 'Trein',
        'accommodation' => 'Accommodatie + ontbijt',
        'transfer' => 'Transfer',
        'ticket' => 'Tickets',
        'extra' => 'Overig',
    ],
];
