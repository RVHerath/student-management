<?php

return [
    'initial_admin' => [
        'email' => env('STUDENTHUB_ADMIN_EMAIL', 'superadmin@studenthub.com'),
        'name' => env('STUDENTHUB_ADMIN_NAME', 'Super Administrator'),
        'password' => env('STUDENTHUB_ADMIN_PASSWORD'),
    ],
    'admin_account' => [
        'name' => env('STUDENTHUB_ADMIN_ACCOUNT_NAME'),
        'email' => env('STUDENTHUB_ADMIN_ACCOUNT_EMAIL'),
        'password' => env('STUDENTHUB_ADMIN_ACCOUNT_PASSWORD'),
    ],
    'demo_accounts' => [
        'super_admin' => [
            'name' => env('STUDENTHUB_SUPER_ADMIN_NAME', 'Super Administrator'),
            'email' => env('STUDENTHUB_SUPER_ADMIN_EMAIL', 'superadmin@studenthub.com'),
            'password' => env('STUDENTHUB_SUPER_ADMIN_PASSWORD'),
        ],
        'admin' => [
            'name' => env('STUDENTHUB_DEMO_ADMIN_NAME', 'Demo Administrator'),
            'email' => env('STUDENTHUB_DEMO_ADMIN_EMAIL', 'admin@studenthub.com'),
            'password' => env('STUDENTHUB_DEMO_ADMIN_PASSWORD'),
        ],
        'teacher' => [
            'name' => env('STUDENTHUB_TEACHER_NAME', 'Demo Teacher'),
            'email' => env('STUDENTHUB_TEACHER_EMAIL', 'teacher@studenthub.com'),
            'password' => env('STUDENTHUB_TEACHER_PASSWORD'),
        ],
        'student' => [
            'name' => env('STUDENTHUB_STUDENT_NAME', 'Demo Student'),
            'email' => env('STUDENTHUB_STUDENT_EMAIL', 'student@studenthub.com'),
            'password' => env('STUDENTHUB_STUDENT_PASSWORD'),
        ],
    ],
];
