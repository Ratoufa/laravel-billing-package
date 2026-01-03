<?php

declare(strict_types=1);

return [
    'payment_status' => [
        'pending' => 'Pending',
        'succeeded' => 'Succeeded',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ],

    'subscription_status' => [
        'active' => 'Active',
        'trialing' => 'Trialing',
        'past_due' => 'Past Due',
        'cancelled' => 'Cancelled',
        'paused' => 'Paused',
        'incomplete' => 'Incomplete',
    ],

    'plan_interval' => [
        'day' => 'day',
        'week' => 'week',
        'month' => 'month',
        'year' => 'year',
        'per_day' => 'per day',
        'per_week' => 'per week',
        'per_month' => 'per month',
        'per_year' => 'per year',
        'every_day' => 'every :count days',
        'every_week' => 'every :count weeks',
        'every_month' => 'every :count months',
        'every_year' => 'every :count years',
    ],

    'payout_method' => [
        'mobile_money' => 'Mobile Money',
        'bank_transfer' => 'Bank Transfer',
    ],

    'payout_status' => [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ],

    'transaction_status' => [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ],
];
