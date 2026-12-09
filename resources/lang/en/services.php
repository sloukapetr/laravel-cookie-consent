<?php

return [
    'google_tag_manager' => [
        'name' => 'Google Tag Manager',
    ],
    'google_analytics' => [
        'name' => 'Google Analytics',
        'cookies' => [
            'ga' => 'Distinguishes visitors.',
            'ga_prefix' => 'Distinguishes visitors for one measurement.',
        ],
    ],
    'google_ads' => [
        'name' => 'Google Ads',
        'cookies' => [
            '_gcl' => 'Links an ad click with a later visit.',
        ],
    ],
    'meta_pixel' => [
        'name' => 'Meta Pixel',
        'cookies' => [
            '_fbp' => 'Distinguishes the browser for Meta ads.',
            '_fbc' => 'Stores a click on a Meta ad.',
        ],
    ],
    'sklik' => [
        'name' => 'Sklik',
        'cookies' => [
            'sid' => 'Distinguishes the browser for Seznam ads.',
            'udid' => 'Links the browser with Seznam measurement.',
        ],
    ],
];
