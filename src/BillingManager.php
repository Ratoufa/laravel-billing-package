<?php

declare(strict_types=1);

namespace Ratoufa\Billing;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Manager;
use Override;
use Ratoufa\Billing\Contracts\BillingProvider;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Providers\FedaPay\FedaPayProvider;
use Ratoufa\Billing\Providers\NullProvider;

/**
 * @method BillingProvider driver(?string $driver = null)
 */
final class BillingManager extends Manager
{
    /**
     * Get the default driver name.
     */
    public function getDefaultDriver(): string
    {
        /** @var string */
        return $this->config->get('billing.default', 'fedapay');
    }

    /**
     * Get a billing provider instance.
     */
    public function provider(?string $name = null): BillingProvider
    {
        return $this->driver($name);
    }

    /**
     * Create a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function createCustomer(Model $billable, array $options = []): string
    {
        return $this->provider()->createCustomer($billable, $options);
    }

    /**
     * Update a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function updateCustomer(Model $billable, array $options = []): void
    {
        $this->provider()->updateCustomer($billable, $options);
    }

    /**
     * Charge the billable entity.
     *
     * @param  array<string, mixed>  $options
     */
    public function charge(Model $billable, int $amount, array $options = []): Payment
    {
        return $this->provider()->charge($billable, $amount, $options);
    }

    /**
     * Create a payment intent for the billable entity.
     *
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string|int, token: string, checkout_url: string, status: string}
     */
    public function createPaymentIntent(Model $billable, int $amount, array $options = []): array
    {
        return $this->provider()->createPaymentIntent($billable, $amount, $options);
    }

    /**
     * Get the checkout URL for a payment.
     *
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(Model $billable, int $amount, array $options = []): string
    {
        return $this->provider()->getCheckoutUrl($billable, $amount, $options);
    }

    /**
     * Handle an incoming webhook from a billing provider.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(string $provider, array $payload, ?string $signature = null): void
    {
        $this->driver($provider)->handleWebhook($payload, $signature);
    }

    /**
     * Register a custom provider driver.
     *
     * @param  string  $driver
     */
    #[Override]
    public function extend($driver, Closure $callback): static
    {
        $this->customCreators[$driver] = $callback;

        return $this;
    }

    /**
     * Create an instance of the FedaPay driver.
     */
    protected function createFedapayDriver(): FedaPayProvider
    {
        /** @var array<string, mixed> $config */
        $config = $this->config->get('billing.providers.fedapay', []);

        return new FedaPayProvider($config);
    }

    /**
     * Create an instance of the Null driver (for testing).
     */
    protected function createNullDriver(): NullProvider
    {
        return new NullProvider([]);
    }
}
