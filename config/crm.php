<?php

return [
    'seed_user' => [
        'name' => env('CRM_SEED_USER_NAME'),
        'email' => env('CRM_SEED_USER_EMAIL'),
        'password' => env('CRM_SEED_USER_PASSWORD'),
        'role' => env('CRM_SEED_USER_ROLE', 'administrator'),
    ],
];