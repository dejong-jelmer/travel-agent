<?php

return [
    // Page titles
    'title_index' => 'Reizen',
    'title_create' => 'Nieuwe reis',
    'title_show' => 'Reis details',
    'title_edit' => 'Reis bewerken',

    // Flash messages
    'created' => 'Reis is aangemaakt',
    'updated' => 'Reis is aangepast',
    'deleted' => 'Reis is verwijderd',

    // Traveler
    'traveler' => [
        'adult' => 'Volwassene',
        'child' => 'Kind',
    ],

    // Key fact icons
    'key_fact_icon' => [
        'train' => 'Trein',
        'night' => 'Nacht',
        'clock' => 'Tijd',
        'transfer' => 'Overstap',
        'location' => 'Locatie',
        'bed' => 'Overnachting',
        'breakfast' => 'Ontbijt',
        'mountain' => 'Bergen',
        'calendar' => 'Kalender',
        'sun' => 'Zon',
        'info' => 'Informatie',
    ],

    // Hero focus points
    'hero_focus' => [
        '0% 0%' => 'Linksboven',
        '50% 0%' => 'Middenboven',
        '100% 0%' => 'Rechtsboven',
        '0% 50%' => 'Links',
        '50% 50%' => 'Midden',
        '100% 50%' => 'Rechts',
        '0% 100%' => 'Linksonder',
        '50% 100%' => 'Middenonder',
        '100% 100%' => 'Rechtsonder',
    ],

    // Highlight categories
    'highlight_category' => [
        'roman' => 'Romeins',
        'church' => 'Kerk',
        'castle' => 'Kasteel',
        'historic_village' => 'Historisch dorp',
        'historic_city' => 'Historische stad',
        'museum' => 'Museum',
        'theater' => 'Theater',
        'viewpoint' => 'Uitzicht',
        'square' => 'Plein en markt',
        'walk' => 'Wandeling',
        'mountain' => 'Bergen',
        'garden' => 'Tuin en park',
        'water' => 'Rivier en meer',
        'food' => 'Eten',
        'wine' => 'Wijn',
        'prehistory' => 'Prehistorie',
        'cave' => 'Grot',
        'day_trip' => 'Dagtochten',
        'romantic' => 'Romantiek',
        'other' => 'Bezienswaardigheid',
    ],

    // Heading above the highlights of a trip without its own highlights_title
    'highlights_heading_default' => 'Wat je er kunt ontdekken',

    // The "past deze reis bij je" block: its closing line when the trip has none of its own
    'fit_closing_line_default' => 'Twijfel je? Stel je vraag, dan zeg ik eerlijk of het past.',

    // Items
    'item' => [
        'type' => [
            'inclusion' => 'Inclusief',
            'exclusion' => 'Exclusief',
            'optional' => 'Optioneel',
        ],
        'inclusion' => [
            'itinerary' => 'Persoonlijk samengesteld reisplan',
            'background_info' => 'Een informatiepakket met routebeschrijving, achtergrond en tips ter plaatse',
            'train_reservations' => 'Zitplaatsreservering waar dat kan',
        ],
        'exclusion' => [
            'additional_meals' => 'Overige maaltijden & dranken',
            'excursions' => 'Overige activiteiten, excursies & tickets',
            'transfers' => 'Overige lokale transfers & verplaatsingen',
            'personal_expenses' => 'Persoonlijke uitgaven',
            'travel_cancellation_insurance' => 'Reis- en/of annuleringsverzekering',
            'local_tourist_tax' => 'Eventuele lokale toeristenbelasting',
        ],
    ],

    // Forms
    'forms' => [
        'tabs' => [
            'items' => 'Inclusies & Exclusies',
        ],
        'sections' => [
            'items' => [
                'inclusions_title' => 'Inbegrepen',
                'exclusions_title' => 'Niet inbegrepen',
            ],
        ],
        'fields' => [
            'trip_items' => [
                'placeholder' => 'Voer item beschrijving in',
            ],
        ],
    ],
    'practical-info' => [
        'sections' => [
            'travel_period' => 'Reisperiode',
            'departure_dates' => 'Vertrekdata',
            'outbound_return' => 'Heen- en terugreis',
            'transport' => 'Vervoer tijdens de reis',
            'accommodation' => 'Logies',
            'additional' => 'Overige',
        ],
    ],

    // Transport
    'transport' => [
        'train' => 'Trein',
        'ferry' => 'Veerboot',
        'bus' => 'Bus',
        'taxi' => 'Taxi',
        'transfer' => 'Transfer',
        'airplane' => 'Vliegtuig',
    ],

    'format' => [
        'locked' => [
            'individual' => 'De reisvorm kan niet worden gewijzigd zolang er boekingen zijn die nog moeten vertrekken.',
            'group' => 'De reisvorm kan niet worden gewijzigd zolang de reis vertrekken heeft. Verwijder eerst de vertrekken.',
        ],
    ],

    // How a trip travels, shown on the trip cards: by night train when its itinerary has a night train
    'travel_mode' => [
        'night_train' => 'Nachttrein',
        'day_train' => 'Dagtrein',
    ],
];
