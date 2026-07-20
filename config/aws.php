<?php

return [
    'credentials' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
    ],

    // The Pricing API only exists in us-east-1 and ap-south-1.
    // But it can return data for ALL regions via the regionCode filter.
    'pricing' => [
        'region'  => 'us-east-1',
        'version' => 'latest',
    ],

    // Cache duration in seconds (default: 10 minutes)
    'cache_ttl' => env('AWS_PRICING_CACHE_TTL', 600),
];
