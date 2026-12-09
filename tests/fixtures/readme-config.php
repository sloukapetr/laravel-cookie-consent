<?php

return [
    'sites' => [
        'example' => [
            'hosts' => ['example.test'],
            'name' => 'Example',
            'consent_version' => 1,
            'policy' => 'https://example.test/cookies',
            'services' => [
                'google_tag_manager' => [
                    'id' => env('COOKIE_CONSENT_GTM_ID'),
                    'load' => 'after_consent',
                ],
                'google_analytics' => [
                    'id' => env('COOKIE_CONSENT_GA_ID'),
                    'category' => 'statistics',
                ],
            ],
        ],
        'shop' => [
            'hosts' => ['shop.example.test'],
            'name' => 'Example shop',
            'consent_version' => 1,
            'policy' => 'https://shop.example.test/cookies',
            'services' => [
                'google_ads' => [
                    'id' => env('COOKIE_CONSENT_ADS_ID'),
                    'category' => 'marketing',
                    'conversions' => [
                        'purchase' => env('COOKIE_CONSENT_ADS_PURCHASE_LABEL'),
                    ],
                ],
                'meta_pixel' => [
                    'id' => env('COOKIE_CONSENT_META_PIXEL_ID'),
                    'category' => 'marketing',
                    'events' => [
                        'purchase' => 'Purchase',
                    ],
                ],
                'sklik' => [
                    'sem_id' => env('COOKIE_CONSENT_SKLIK_SEM_ID'),
                    'category' => 'marketing',
                    'load' => 'after_consent',
                    'events' => [
                        'purchase' => 'purchase',
                    ],
                ],
            ],
        ],
    ],
];
