<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Models\Plan;
use Ratoufa\Billing\Models\Subscription;

interface BillableContract
{
    /**
     * Get all of the subscriptions for the billable entity.
     */
    public function subscriptions(): MorphMany;

    /**
     * Get all of the payments for the billable entity.
     */
    public function payments(): MorphMany;

    /**
     * Get a subscription by name.
     */
    public function subscription(string $name = 'default'): ?Subscription;

    /**
     * Determine if the billable entity is subscribed to a given plan.
     */
    public function subscribed(string $name = 'default', Plan|int|string|null $plan = null): bool;

    /**
     * Determine if the billable entity is on trial.
     */
    public function onTrial(string $name = 'default'): bool;

    /**
     * Begin creating a new subscription.
     */
    public function newSubscription(string $name, Plan|int|string $plan): SubscriptionBuilderContract;

    /**
     * Make a one-time charge.
     *
     * @param  array<string, mixed>  $options
     */
    public function charge(int $amount, array $options = []): Payment;

    /**
     * Get the checkout URL for a payment.
     *
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(int $amount, array $options = []): string;

    /**
     * Create the billable entity as a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function createAsCustomer(array $options = []): string;

    /**
     * Get the billable entity's name for billing purposes.
     */
    public function getBillingName(): string;

    /**
     * Get the billable entity's email for billing purposes.
     */
    public function getBillingEmail(): string;

    /**
     * Get the billable entity's phone for billing purposes.
     */
    public function getBillingPhone(): ?string;
}
