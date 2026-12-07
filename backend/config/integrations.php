<?php

/*
 * Presence (true/false) of each integration environment variable. Computed when
 * configuration is loaded so it keeps working with `php artisan config:cache`.
 * Values are never exposed: only whether they are set.
 */
return [
    'env_present' => [
        'RAZORPAY_KEY_ID' => filled(env('RAZORPAY_KEY_ID')),
        'RAZORPAY_KEY_SECRET' => filled(env('RAZORPAY_KEY_SECRET')),
        'RAZORPAY_WEBHOOK_SECRET' => filled(env('RAZORPAY_WEBHOOK_SECRET')),
        'AI_PROVIDER' => filled(env('AI_PROVIDER')),
        'AI_BASE_URL' => filled(env('AI_BASE_URL')),
        'AI_API_KEY' => filled(env('AI_API_KEY')),
        'AI_MODEL' => filled(env('AI_MODEL')),
        'MAIL_MAILER' => filled(env('MAIL_MAILER')),
        'MAIL_HOST' => filled(env('MAIL_HOST')),
        'MAIL_USERNAME' => filled(env('MAIL_USERNAME')),
        'MAIL_PASSWORD' => filled(env('MAIL_PASSWORD')),
        'MAIL_FROM_ADDRESS' => filled(env('MAIL_FROM_ADDRESS')),
        'FCM_PROJECT_ID' => filled(env('FCM_PROJECT_ID')),
        'FCM_CREDENTIALS_PATH' => filled(env('FCM_CREDENTIALS_PATH')),
        'SMS_PROVIDER' => filled(env('SMS_PROVIDER')),
        'SMS_API_KEY' => filled(env('SMS_API_KEY')),
        'SMS_SENDER_ID' => filled(env('SMS_SENDER_ID')),
        'FLIGHT_SEARCH_PROVIDER' => filled(env('FLIGHT_SEARCH_PROVIDER')),
        'FLIGHT_SEARCH_API_KEY' => filled(env('FLIGHT_SEARCH_API_KEY')),
        'HOTEL_SEARCH_PROVIDER' => filled(env('HOTEL_SEARCH_PROVIDER')),
        'HOTEL_SEARCH_API_KEY' => filled(env('HOTEL_SEARCH_API_KEY')),
        'AWARD_PROVIDER' => filled(env('AWARD_PROVIDER')),
        'AWARD_API_KEY' => filled(env('AWARD_API_KEY')),
        'BALANCE_SYNC_PROVIDER' => filled(env('BALANCE_SYNC_PROVIDER')),
        'BALANCE_SYNC_CLIENT_ID' => filled(env('BALANCE_SYNC_CLIENT_ID')),
        'BALANCE_SYNC_CLIENT_SECRET' => filled(env('BALANCE_SYNC_CLIENT_SECRET')),
        'BILLPAY_PROVIDER' => filled(env('BILLPAY_PROVIDER')),
        'BILLPAY_API_KEY' => filled(env('BILLPAY_API_KEY')),
        'CREDIT_BUREAU_PROVIDER' => filled(env('CREDIT_BUREAU_PROVIDER')),
        'CREDIT_BUREAU_API_KEY' => filled(env('CREDIT_BUREAU_API_KEY')),
        'INSURANCE_PROVIDER' => filled(env('INSURANCE_PROVIDER')),
        'INSURANCE_API_KEY' => filled(env('INSURANCE_API_KEY')),
        'LENDING_PROVIDER' => filled(env('LENDING_PROVIDER')),
        'LENDING_API_KEY' => filled(env('LENDING_API_KEY')),
        'GIFTCARD_PROVIDER' => filled(env('GIFTCARD_PROVIDER')),
        'GIFTCARD_API_KEY' => filled(env('GIFTCARD_API_KEY')),
    ],
];
