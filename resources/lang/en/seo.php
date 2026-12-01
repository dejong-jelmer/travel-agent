<?php

return [
    // alt text of the default Open Graph image (config seo.default_og_image)
    'og_image_alt' => 'Sunlit platform beneath a historic station roof with a clock and departure boards',

    // description of the organization in the TravelAgency schema; keep it in sync with public/*/site.webmanifest
    'organization_description' => 'Train journeys through Europe with a story. Personally curated, fully arranged.',

    'home' => [

        // shown after the brand name (see HomeController::home)
        'title' => 'Train journeys through Europe with a story',
        'og_title' => 'More human. Because we travel.',
        'description' => 'Train journeys for curious people who want to discover what makes a place special. I put together your trip and arrange the trains and accommodations.',
    ],

    'trips' => [
        'title' => 'Tailored, organized train journeys through Europe',

        'description' => 'View all train journeys - carefully thought-out routes to European destinations, fully curated and hassle-free along the way.',
    ],

    'about' => [
        'title' => 'About me',
        'description' => 'Jelmer de Jong, a former history teacher, puts together train journeys to places with a story. Read why and how I do it.',

    ],

    'vvkr' => [
        'title' => 'Affiliated with the VvKR',
        'description' => 'Omdat We Reizen is a member of the VvKR - the Association of Small-Scale Travel Organizations. Read what this means for the quality and security of your trip.',

    ],

    'guarantee' => [
        'title' => 'STO Garant - your travel sum protected',
        'description' => 'As the law requires for every package holiday, your travel sum is protected via STO Garant. Read how this guarantee scheme works and what it means for you.',

    ],

    'sustainability' => [
        'title' => 'My choices for people and place',
        'description' => 'Which choices I make when I put together a trip: the train as the starting point, small-scale accommodations and local providers.',
    ],

    'blog' => [
        'title' => 'My stories - train journeys through Europe',
        'description' => 'Stories and practical tips about traveling by train through Europe. From destinations and routes to how to get there without flying - read along on the way.',

    ],

    // noindex
    'privacy' => [

        'title' => 'Privacy Statement',
        'description' => 'Read how I handle your personal data when booking a trip.',

    ],

    'terms' => [
        'title' => 'General Terms and Conditions',
        'description' => 'The terms and conditions for booking a train journey with Omdat We Reizen.',
    ],

    // destination page examples (real values ​​via trip props)
    'bordeaux' => [
        'title' => 'By train to Bordeaux | Wine City, Chartrons & history',

        'description' => 'By train to Bordeaux, without flying. Through the Chartrons district with its Dutch-Flemish trading history - stay in the heart of the Chartrons.',

    ],

    'perigord' => [
        'title' => 'Train Journey Périgord Noir | By train to the Dordogne',

        'description' => 'How do you travel by train to Les Eyzies and the Périgord Noir? A fully curated journey through the Dordogne - prehistory, villages and tranquility, everything arranged.',
    ],
];
