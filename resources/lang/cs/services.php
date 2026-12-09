<?php

return [
    'google_tag_manager' => [
        'name' => 'Google Tag Manager',
    ],
    'google_analytics' => [
        'name' => 'Google Analytics',
        'cookies' => [
            'ga' => 'Rozliší návštěvníky.',
            'ga_prefix' => 'Rozliší návštěvníky pro konkrétní měření.',
        ],
    ],
    'google_ads' => [
        'name' => 'Google Ads',
        'cookies' => [
            '_gcl' => 'Spojí kliknutí na reklamu s pozdější návštěvou.',
        ],
    ],
    'meta_pixel' => [
        'name' => 'Meta Pixel',
        'cookies' => [
            '_fbp' => 'Rozliší prohlížeč pro reklamu Meta.',
            '_fbc' => 'Uloží kliknutí na reklamu Meta.',
        ],
    ],
    'sklik' => [
        'name' => 'Sklik',
        'cookies' => [
            'sid' => 'Rozliší prohlížeč pro reklamu Seznamu.',
            'udid' => 'Spojí prohlížeč s měřením Seznamu.',
        ],
    ],
];
