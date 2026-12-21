<?php

declare(strict_types=1);

return [

    'timezone' => env('AUSTRALIA_TIMEZONE', 'Australia/Sydney'),

    'abr' => [
        'guid' => env('ABR_GUID'),
        'timeout' => 5,
        'cache_hours' => 24,

        // What the abn_active and abn_matches validation rules do when the register cannot be reached: 'fail' or 'pass'.
        'when_unavailable' => env('ABR_WHEN_UNAVAILABLE', 'fail'),
    ],

];
