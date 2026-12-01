<?php

/*
|--------------------------------------------------------------------------
| Payment gateways (PRD §6.4)
|--------------------------------------------------------------------------
| PAYMENT_GATEWAY selects the active driver: "paystack", "flutterwave", or
| "fake" (local/testing only — refused in production).
*/

return [

    'default' => env('PAYMENT_GATEWAY', 'fake'),

    'paystack' => [
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
    ],

    'flutterwave' => [
        'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        // Set the same value as "Secret hash" in the Flutterwave dashboard webhook settings.
        'webhook_hash' => env('FLUTTERWAVE_WEBHOOK_HASH'),
    ],

    'timeout' => 20,
];
