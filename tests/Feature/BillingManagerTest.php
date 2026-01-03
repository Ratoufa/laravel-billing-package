<?php

declare(strict_types=1);

use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Providers\NullProvider;

describe('BillingManager', function (): void {
    it('can resolve billing manager from container', function (): void {
        $manager = app(BillingManager::class);

        expect($manager)->toBeInstanceOf(BillingManager::class);
    });

    it('can get default driver', function (): void {
        $manager = app(BillingManager::class);

        expect($manager->getDefaultDriver())->toBe('null');
    });

    it('can get null provider', function (): void {
        $manager = app(BillingManager::class);
        $provider = $manager->driver('null');

        expect($provider)->toBeInstanceOf(NullProvider::class);
    });

    it('can extend with custom driver', function (): void {
        $manager = app(BillingManager::class);

        $manager->extend('custom', fn (): NullProvider => new NullProvider([]));

        $provider = $manager->driver('custom');

        expect($provider)->toBeInstanceOf(NullProvider::class);
    });
});
