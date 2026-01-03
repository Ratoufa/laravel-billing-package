<?php

declare(strict_types=1);

return [
    'payment_status' => [
        'pending' => 'En attente',
        'succeeded' => 'Reussi',
        'failed' => 'Echoue',
        'refunded' => 'Rembourse',
    ],

    'subscription_status' => [
        'active' => 'Actif',
        'trialing' => 'En periode d\'essai',
        'past_due' => 'Paiement en retard',
        'cancelled' => 'Annule',
        'paused' => 'En pause',
        'incomplete' => 'Incomplet',
    ],

    'plan_interval' => [
        'day' => 'jour',
        'week' => 'semaine',
        'month' => 'mois',
        'year' => 'an',
        'per_day' => 'par jour',
        'per_week' => 'par semaine',
        'per_month' => 'par mois',
        'per_year' => 'par an',
        'every_day' => 'tous les :count jours',
        'every_week' => 'toutes les :count semaines',
        'every_month' => 'tous les :count mois',
        'every_year' => 'tous les :count ans',
    ],

    'payout_method' => [
        'mobile_money' => 'Mobile Money',
        'bank_transfer' => 'Virement bancaire',
    ],

    'payout_status' => [
        'pending' => 'En attente',
        'processing' => 'En cours',
        'completed' => 'Termine',
        'failed' => 'Echoue',
    ],

    'transaction_status' => [
        'pending' => 'En attente',
        'completed' => 'Termine',
        'failed' => 'Echoue',
        'refunded' => 'Rembourse',
    ],
];
