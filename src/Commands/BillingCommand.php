<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Commands;

use Illuminate\Console\Command;

final class BillingCommand extends Command
{
    public $signature = 'laravel-billing';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
