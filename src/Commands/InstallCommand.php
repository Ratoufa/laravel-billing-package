<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Commands;

use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\warning;

final class InstallCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'billing:install';

    /**
     * @var string
     */
    protected $description = 'Install the Laravel Billing package';

    public function handle(): int
    {
        info('Installing Laravel Billing...');

        $this->publishConfig();
        $this->publishMigrations();

        $includeMarketplace = confirm(
            label: 'Do you want to include marketplace migrations (commissions and payouts)?',
            default: false,
            hint: 'Required if you need to handle seller commissions and payouts'
        );

        if ($includeMarketplace) {
            $this->publishMarketplaceMigrations();
        }

        $this->displayNextSteps();

        return self::SUCCESS;
    }

    private function publishConfig(): void
    {
        spin(
            callback: fn () => $this->callSilently('vendor:publish', [
                '--tag' => 'laravel-billing-config',
            ]),
            message: 'Publishing configuration...'
        );
    }

    private function publishMigrations(): void
    {
        spin(
            callback: fn () => $this->callSilently('vendor:publish', [
                '--tag' => 'laravel-billing-migrations',
            ]),
            message: 'Publishing migrations...'
        );
    }

    private function publishMarketplaceMigrations(): void
    {
        note('Marketplace migrations will be included when BILLING_MARKETPLACE_ENABLED=true in your .env');
    }

    private function displayNextSteps(): void
    {
        info('Laravel Billing installed successfully!');

        note('Next steps:');
        note('');
        note('1. Configure your .env file with FedaPay credentials:');
        warning('   FEDAPAY_PUBLIC_KEY=your_public_key');
        warning('   FEDAPAY_SECRET_KEY=your_secret_key');
        warning('   FEDAPAY_ENV=sandbox');
        note('');
        note('2. Run migrations:');
        warning('   php artisan migrate');
        note('');
        note('3. Add the Billable trait to your User model:');
        warning('   use Ratoufa\Billing\Concerns\Billable;');
        note('');
    }
}
