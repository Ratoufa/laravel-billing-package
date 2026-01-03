<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use DateTimeInterface;
use Ratoufa\Billing\Models\Subscription;

interface SubscriptionBuilderContract
{
    /**
     * Set the number of trial days.
     */
    public function trialDays(int $days): static;

    /**
     * Set the trial end date.
     */
    public function trialUntil(DateTimeInterface $date): static;

    /**
     * Skip the trial period.
     */
    public function skipTrial(): static;

    /**
     * Apply a coupon to the subscription.
     */
    public function withCoupon(string $coupon): static;

    /**
     * Add metadata to the subscription.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function withMetadata(array $metadata): static;

    /**
     * Set the subscription quantity.
     */
    public function quantity(int $quantity): static;

    /**
     * Create the subscription.
     *
     * @param  array<string, mixed>  $options
     */
    public function create(array $options = []): Subscription;

    /**
     * Create the subscription without requiring payment.
     */
    public function createWithoutPayment(): Subscription;

    /**
     * Get the checkout URL for the subscription.
     *
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(array $options = []): string;

    /**
     * Get the payment intent for the subscription.
     *
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string|int, token: string, checkout_url: string, status: string}
     */
    public function getPaymentIntent(array $options = []): array;
}
