<?php

return [
    'db' => [
        'host' => 'localhost',
        'name' => 'food_delivery',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => 'https://yourdomain.com',
        'force_https' => true,
        'timezone' => 'Asia/Manila',
        'default_currency' => 'PHP',
    ],
    'jwt' => [
        'secret' => 'CHANGE_ME',
        'issuer' => 'food-delivery',
        'ttl_seconds' => 60 * 60 * 24 * 7,
    ],
    'payments' => [
        'stripe_secret' => '',
        'paypal_client_id' => '',
        'paymaya_public_key' => '',
        'gcash_merchant_id' => '',
    ],
];
