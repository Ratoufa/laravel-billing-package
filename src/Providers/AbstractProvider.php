<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Ratoufa\Billing\Contracts\BillingProvider;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Models\Subscription;

abstract class AbstractProvider implements BillingProvider
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(protected readonly array $config)
    {
        $this->boot();
    }

    /**
     * Get a configuration value.
     */
    final public function getConfig(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->config, $key, $default);
    }

    /**
     * Get the configured currency.
     */
    final public function getCurrency(): string
    {
        /** @var string */
        return $this->getConfig('currency', 'XOF');
    }

    /**
     * Determine if the provider is in production mode.
     */
    final public function isProduction(): bool
    {
        return $this->getConfig('environment', 'sandbox') === 'live';
    }

    /**
     * Update a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function updateCustomer(Model $billable, array $options = []): void
    {
        // Default: no-op, override if provider supports it
    }

    /**
     * Delete a customer from the billing provider.
     */
    public function deleteCustomer(Model $billable): void
    {
        // Default: no-op, override if provider supports it
    }

    /**
     * Sync the subscription status from the provider.
     */
    public function syncSubscriptionStatus(Subscription $subscription): Subscription
    {
        return $subscription;
    }

    /**
     * Cancel a subscription immediately in the provider.
     */
    public function cancelSubscriptionImmediately(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => SubscriptionStatusEnum::Cancelled->value,
            'ends_at' => now(),
        ]);

        /** @var Subscription */
        return $subscription->fresh();
    }

    /**
     * Validate a webhook signature.
     */
    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    /**
     * Determine if the provider supports recurring payments.
     */
    public function supportsRecurringPayments(): bool
    {
        return false;
    }

    /**
     * Determine if the provider supports storing payment methods.
     */
    public function supportsPaymentMethods(): bool
    {
        return false;
    }

    /**
     * Boot the provider (called after construction).
     */
    protected function boot(): void
    {
        // Override in child classes for initialization
    }

    /**
     * Create a payment record in the database.
     *
     * @param  array<string, mixed>  $metadata
     */
    protected function createPaymentRecord(
        Model $billable,
        int $amount,
        string $status,
        ?string $providerPaymentId = null,
        array $metadata = []
    ): Payment {
        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        return $paymentModel::create([
            'billable_type' => $billable::class,
            'billable_id' => $billable->getKey(),
            'provider' => $this->name(),
            'provider_payment_id' => $providerPaymentId,
            'amount' => $amount,
            'currency' => $this->getCurrency(),
            'status' => $status,
            'metadata' => $metadata,
        ]);
    }
}
