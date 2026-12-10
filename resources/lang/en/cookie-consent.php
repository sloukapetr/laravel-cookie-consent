<?php

return [
    'region' => 'Cookie consent',
    'title' => 'Cookies on :name',
    'this_site' => 'this site',
    'text' => 'We use cookies to run the site and, if you allow it, to measure visits and show ads.',
    'policy' => 'Cookie policy',
    'vendor_policy' => 'Vendor policy',
    'reject' => 'Reject all',
    'settings' => 'Settings',
    'accept' => 'Accept all',
    'save' => 'Save choice',
    'error' => 'The choice could not be saved. Try again.',
    'necessary' => [
        'consent' => 'Stores your cookie choice.',
        'session' => 'Keeps the browser session, for example a login.',
        'xsrf' => 'Protects submitted forms from another site.',
    ],
    'duration' => [
        'minutes' => '{1} :count minute|[2,*] :count minutes',
        'hours' => '{1} :count hour|[2,*] :count hours',
        'days' => '{1} :count day|[2,*] :count days',
        'months' => '{1} :count month|[2,*] :count months',
        'years' => '{1} :count year|[2,*] :count years',
        'session' => 'until the browser closes',
        'consent' => ':accepted, :rejected if rejected',
    ],
];
