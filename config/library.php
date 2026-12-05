<?php

return [
    'loan_days' => 14,
    'renewal_days' => 14,
    'max_renewals' => 1,
    'pickup_hours' => 48,
    'vote_threshold' => 10,
    'seed_admin' => [
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],
];
