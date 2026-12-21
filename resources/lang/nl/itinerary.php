<?php

return [
    // Page titles
    'title_index' => 'Reisschema',
    'title_create' => 'Nieuwe reisdag',
    'title_edit' => 'Reisdag bewerken',

    // Flash messages
    'created' => 'Reisdag is aangemaakt',
    'updated' => 'Reisdag is aangepast',
    'deleted' => 'Reisdag is verwijderd',

    // Types
    'type' => [
        'night_train' => 'Nachttrein',
        'train' => 'Treinreis',
        'stay' => 'Verblijf',
        'optional' => 'Optioneel',
    ],

    // Shown on the trip page below the first item of a run of days with the same accommodation
    'accommodation_label' => '{1} Je verblijft in :accommodation|[2,*] Je verblijft :count nachten in :accommodation',
    // Shown instead on a night train, as the night is spent on board
    'night_train_accommodation_label' => '{1} Je overnacht in :accommodation|[2,*] Je overnacht :count nachten in :accommodation',
];
