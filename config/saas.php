<?php

return [
    // Pakistan time: used when the AI turns "kal subah 10 baje" into a real date
    'timezone' => env('APP_TIMEZONE', 'Asia/Karachi'),

    // New clinic that signs up by itself starts on a free trial (no WhatsApp in the trial).
    // These are only the DEFAULTS: the admin changes them in the admin panel (Settings page).
    'trial_days'   => (int) env('SAAS_TRIAL_DAYS', 7),
    'trial_credit' => (float) env('SAAS_TRIAL_CREDIT', 50), // Rs given free at signup (covers a few voice appointments)

    // Default prices for a new clinic (admin can change them per clinic)
    'default_message_rate' => (float) env('SAAS_MESSAGE_RATE', 10), // Rs per WhatsApp message
    'default_voice_rate'   => (float) env('SAAS_VOICE_RATE', 2),    // Rs per voice appointment (covers the Groq cost)

    // Plans a clinic can buy online. Prices are in the currency below, credit is in the app's "Rs" credit.
    'currency' => strtolower((string) env('SAAS_CURRENCY', 'pkr')),
    'plans' => [
        'basic' => ['name' => 'Basic', 'price' => 1500, 'days' => 30, 'credit' => 500],
        'pro'   => ['name' => 'Pro',   'price' => 3500, 'days' => 30, 'credit' => 1500],
    ],
    'topup_min' => 100,
    'topup_max' => 100000,

    'default_instructions' => 'Please bring your previous reports, if you have any.',

    // First admin account created by: php artisan migrate --seed
    // (change the password after the first login, or use: php artisan admin:create)
    'admin_email'    => env('ADMIN_EMAIL', 'admin@example.com'),
    'admin_password' => env('ADMIN_PASSWORD', 'admin12345'),
];
