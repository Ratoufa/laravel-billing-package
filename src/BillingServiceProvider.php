<?php

declare(strict_types=1);

namespace Ratoufa\Billing;

use Ratoufa\Billing\Commands\BillingCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class BillingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-billing')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_laravel_billing_table')
            ->hasCommand(BillingCommand::class);
    }
}
