<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Facades;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Contracts\BillingProvider;
use Ratoufa\Billing\Models\Payment;

/**
 * @method static BillingProvider provider(?string $name = null)
 * @method static BillingProvider driver(?string $driver = null)
 * @method static string createCustomer(Model $billable, array $options = [])
 * @method static void updateCustomer(Model $billable, array $options = [])
 * @method static Payment charge(Model $billable, int $amount, array $options = [])
 * @method static array createPaymentIntent(Model $billable, int $amount, array $options = [])
 * @method static string getCheckoutUrl(Model $billable, int $amount, array $options = [])
 * @method static void handleWebhook(string $provider, array $payload, ?string $signature = null)
 * @method static BillingManager extend(string $driver, \Closure $callback)
 *
 * @see BillingManager
 */
final class Billing extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BillingManager::class;
    }
}
