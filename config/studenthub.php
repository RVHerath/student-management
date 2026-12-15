<?php

return [
    'initial_admin' => [
        'email' => env('STUDENTHUB_ADMIN_EMAIL', 'admin@studenthub.com'),
        'name' => env('STUDENTHUB_ADMIN_NAME', 'Administrator'),
        'password' => env('STUDENTHUB_ADMIN_PASSWORD'),
    ],
];
