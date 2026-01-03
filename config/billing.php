<?php

declare(strict_types=1);

// config for Ratoufa/Billing

return [
    /*
    |--------------------------------------------------------------------------
    | Default Billing Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default billing provider that will be used
    | when processing payments and subscriptions. You may set this to any
    | of the providers defined in the "providers" array below.
    |
    */

    'default' => env('BILLING_PROVIDER', 'fedapay'),

    /*
    |--------------------------------------------------------------------------
    | Billing Providers
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many billing providers as you wish.
    | Each provider has its own configuration options.
    |
    */

    'providers' => [
        'fedapay' => [
            'driver' => 'fedapay',
            'public_key' => env('FEDAPAY_PUBLIC_KEY'),
            'secret_key' => env('FEDAPAY_SECRET_KEY'),
            'environment' => env('FEDAPAY_ENV', 'sandbox'),
            'currency' => env('FEDAPAY_CURRENCY', 'XOF'),
            'webhook_secret' => env('FEDAPAY_WEBHOOK_SECRET'),
        ],

        // Future providers can be added here:
        // 'stripe' => [
        //     'driver' => 'stripe',
        //     'key' => env('STRIPE_KEY'),
        //     'secret' => env('STRIPE_SECRET'),
        //     'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Classes
    |--------------------------------------------------------------------------
    |
    | You may override the default models used by the billing package.
    | This allows you to extend the base models with your own.
    |
    */

    'models' => [
        'plan' => Ratoufa\Billing\Models\Plan::class,
        'subscription' => Ratoufa\Billing\Models\Subscription::class,
        'payment' => Ratoufa\Billing\Models\Payment::class,
        'transaction' => Ratoufa\Billing\Models\Transaction::class,
        'payout' => Ratoufa\Billing\Models\Payout::class,
        'merchant' => 'App\\Models\\Organization', // Model that uses Commissionable trait
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Tables
    |--------------------------------------------------------------------------
    |
    | You may customize the table names used by the billing package.
    |
    */

    'tables' => [
        'plans' => 'billing_plans',
        'subscriptions' => 'billing_subscriptions',
        'payments' => 'billing_payments',
        'transactions' => 'billing_transactions',
        'payouts' => 'billing_payouts',
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Settings
    |--------------------------------------------------------------------------
    |
    | Configure the webhook route and middleware for receiving provider
    | notifications about payment status changes.
    |
    */

    'webhooks' => [
        'prefix' => 'billing/webhook',
        'middleware' => ['api'],
        'verify_signature' => env('BILLING_VERIFY_WEBHOOK_SIGNATURE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Settings
    |--------------------------------------------------------------------------
    |
    | Configure default subscription behavior such as grace periods
    | and retry settings for failed payments.
    |
    */

    'subscription' => [
        'grace_days' => env('BILLING_GRACE_DAYS', 3),

        'retry' => [
            'enabled' => env('BILLING_RETRY_ENABLED', true),
            'max_attempts' => env('BILLING_RETRY_MAX_ATTEMPTS', 3),
            'interval_hours' => env('BILLING_RETRY_INTERVAL', 24),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency Settings
    |--------------------------------------------------------------------------
    |
    | Set the default currency and locale for formatting.
    |
    */

    'currency' => [
        'default' => env('BILLING_CURRENCY', 'XOF'),
        'locale' => env('BILLING_CURRENCY_LOCALE', 'fr_FR'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Marketplace Module
    |--------------------------------------------------------------------------
    |
    | Enable and configure the marketplace module for handling commissions
    | and payouts to sellers/merchants.
    |
    */

    'marketplace' => [
        'enabled' => env('BILLING_MARKETPLACE_ENABLED', false),

        'commission' => [
            'default_rate' => env('BILLING_COMMISSION_RATE', 0.10),
            'min_payout_amount' => env('BILLING_MIN_PAYOUT', 1000),
            'currency' => env('BILLING_COMMISSION_CURRENCY', 'XOF'),
        ],

        'payout' => [
            // 'instant' = pay seller immediately after each sale
            // 'batch' = collect and pay on schedule
            'mode' => env('BILLING_PAYOUT_MODE', 'instant'),

            // For batch mode: 'daily', 'weekly', 'monthly', 'manual'
            'schedule' => env('BILLING_PAYOUT_SCHEDULE', 'manual'),
            'day_of_week' => env('BILLING_PAYOUT_DAY', 1), // Monday
            'day_of_month' => env('BILLING_PAYOUT_DAY_MONTH', 1),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    |
    | Configure billing-related notifications.
    |
    */

    'notifications' => [
        'renewal_reminder_days' => 3,
        'admin_email' => env('BILLING_ADMIN_EMAIL'),
    ],
];
