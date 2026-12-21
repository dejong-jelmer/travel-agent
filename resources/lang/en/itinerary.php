<?php

return [
    // Page titles
    'title_index' => 'Itinerary',
    'title_create' => 'New itinerary day',
    'title_edit' => 'Edit itinerary day',

    // Flash messages
    'created' => 'Itinerary day has been created',
    'updated' => 'Itinerary day has been updated',
    'deleted' => 'Itinerary day has been deleted',

    // Types
    'type' => [
        'night_train' => 'Night train',
        'train' => 'Train journey',
        'stay' => 'Stay',
        'optional' => 'Optional',
    ],

    // Shown on the trip page below the first item of a run of days with the same accommodation
    'accommodation_label' => '{1} You stay at :accommodation|[2,*] You stay :count nights at :accommodation',
    // Shown instead on a night train, as the night is spent on board
    'night_train_accommodation_label' => '{1} You spend the night in :accommodation|[2,*] You spend :count nights in :accommodation',
];
