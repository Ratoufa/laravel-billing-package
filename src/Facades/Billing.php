<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Ratoufa\Billing\Billing
 */
final class Billing extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ratoufa\Billing\Billing::class;
    }
}
