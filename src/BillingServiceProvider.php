<?php

declare(strict_types=1);

namespace Ratoufa\Billing;

use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberUtil;
use Ratoufa\Billing\Commands\InstallCommand;
use Ratoufa\Billing\Commands\ProcessRecurringPaymentsCommand;
use Ratoufa\Billing\Commands\ProcessScheduledPayoutsCommand;
use Ratoufa\Billing\Services\CarrierMapper;
use Ratoufa\Billing\Services\CommissionCalculator;
use Ratoufa\Billing\Services\CommissionService;
use Ratoufa\Billing\Services\InstantPayoutService;
use Ratoufa\Billing\Services\PhoneNumberService;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class BillingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('billing')
            ->hasConfigFile('billing')
            ->hasRoute('billing')
            ->hasTranslations()
            ->hasMigrations($this->getMigrations())
            ->hasCommands($this->getCommands());
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(BillingManager::class, fn ($app): BillingManager => new BillingManager($app));

        $this->app->alias(BillingManager::class, 'billing');

        $this->registerPhoneServices();
        $this->registerMarketplaceServices();
    }

    private function registerPhoneServices(): void
    {
        $this->app->singleton(PhoneNumberUtil::class, fn (): PhoneNumberUtil => PhoneNumberUtil::getInstance());

        $this->app->singleton(
            PhoneNumberToCarrierMapper::class,
            fn (): PhoneNumberToCarrierMapper => PhoneNumberToCarrierMapper::getInstance()
        );

        $this->app->singleton(CarrierMapper::class);

        $this->app->singleton(PhoneNumberService::class, fn ($app): PhoneNumberService => new PhoneNumberService(
            $app->make(PhoneNumberUtil::class),
            $app->make(PhoneNumberToCarrierMapper::class),
        ));
    }

    private function registerMarketplaceServices(): void
    {
        $this->app->singleton(CommissionCalculator::class);

        $this->app->singleton(CommissionService::class, fn ($app): CommissionService => new CommissionService(
            $app->make(CommissionCalculator::class),
        ));

        $this->app->singleton(InstantPayoutService::class, fn ($app): InstantPayoutService => new InstantPayoutService(
            $app->make(BillingManager::class),
            $app->make(CommissionCalculator::class),
        ));
    }

    /**
     * @return array<int, string>
     */
    private function getMigrations(): array
    {
        $migrations = [
            'create_billing_plans_table',
            'create_billing_subscriptions_table',
            'create_billing_payments_table',
        ];

        if ($this->marketplaceEnabled()) {
            $migrations[] = 'create_billing_payouts_table';
            $migrations[] = 'create_billing_transactions_table';
        }

        return $migrations;
    }

    /**
     * @return array<int, class-string>
     */
    private function getCommands(): array
    {
        $commands = [
            InstallCommand::class,
            ProcessRecurringPaymentsCommand::class,
        ];

        if ($this->marketplaceEnabled()) {
            $commands[] = ProcessScheduledPayoutsCommand::class;
        }

        return $commands;
    }

    private function marketplaceEnabled(): bool
    {
        return (bool) config('billing.marketplace.enabled', false);
    }
}
