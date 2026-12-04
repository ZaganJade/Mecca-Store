<?php

return [
    'seed' => [
        'owner' => [
            'name' => env('SEED_OWNER_NAME', 'Owner Mecca Store'),
            'email' => env('SEED_OWNER_EMAIL', 'owner@meccastore.test'),
            'password' => env('SEED_OWNER_PASSWORD', 'password'),
        ],
        'admin' => [
            'name' => env('SEED_ADMIN_NAME', 'Admin Mecca Store'),
            'email' => env('SEED_ADMIN_EMAIL', 'admin@meccastore.test'),
            'password' => env('SEED_ADMIN_PASSWORD', 'password'),
        ],
    ],
];
