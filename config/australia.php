<?php

declare(strict_types=1);

return [

    'timezone' => env('AUSTRALIA_TIMEZONE', 'Australia/Sydney'),

    'abr' => [
        'guid' => env('ABR_GUID'),
        'timeout' => 5,
        'cache_hours' => 24,
    ],

];
