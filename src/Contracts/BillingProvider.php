<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Models\Subscription;

interface BillingProvider
{
    /**
     * Get the provider name.
     */
    public function name(): string;

    /**
     * Create a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function createCustomer(Model $billable, array $options = []): string;

    /**
     * Update a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function updateCustomer(Model $billable, array $options = []): void;

    /**
     * Delete a customer from the billing provider.
     */
    public function deleteCustomer(Model $billable): void;

    /**
     * Charge the billable entity.
     *
     * @param  array<string, mixed>  $options
     */
    public function charge(Model $billable, int $amount, array $options = []): Payment;

    /**
     * Refund a payment.
     */
    public function refund(Payment $payment, ?int $amount = null): Payment;

    /**
     * Create a payment intent for the billable entity.
     *
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string|int, token: string, checkout_url: string, status: string}
     */
    public function createPaymentIntent(Model $billable, int $amount, array $options = []): array;

    /**
     * Confirm a payment intent.
     *
     * @param  array<string, mixed>  $options
     */
    public function confirmPayment(string $paymentIntentId, array $options = []): Payment;

    /**
     * Get the checkout URL for a payment.
     *
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(Model $billable, int $amount, array $options = []): string;

    /**
     * Sync the subscription status from the provider.
     */
    public function syncSubscriptionStatus(Subscription $subscription): Subscription;

    /**
     * Cancel a subscription immediately in the provider.
     */
    public function cancelSubscriptionImmediately(Subscription $subscription): Subscription;

    /**
     * Handle an incoming webhook from the provider.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $signature = null): void;

    /**
     * Validate a webhook signature.
     */
    public function validateWebhookSignature(string $payload, string $signature): bool;

    /**
     * Determine if the provider supports recurring payments.
     */
    public function supportsRecurringPayments(): bool;

    /**
     * Determine if the provider supports storing payment methods.
     */
    public function supportsPaymentMethods(): bool;

    /**
     * Get the supported currencies.
     *
     * @return array<int, string>
     */
    public function getSupportedCurrencies(): array;
}
