<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Models\Plan;
use Ratoufa\Billing\Models\Subscription;
use Ratoufa\Billing\Services\SubscriptionBuilderService;

/**
 * Add billing capabilities to a model.
 *
 * @property string|null $billing_provider
 * @property string|null $billing_provider_id
 * @property string|null $phone
 * @property string|null $name
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $email
 */
trait Billable
{
    /**
     * Get all of the subscriptions for the billable entity.
     *
     * @return MorphMany<Subscription, $this>
     */
    public function subscriptions(): MorphMany
    {
        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        return $this->morphMany($subscriptionModel, 'billable')->orderByDesc('created_at');
    }

    /**
     * Get all of the payments for the billable entity.
     *
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        return $this->morphMany($paymentModel, 'billable')->orderByDesc('created_at');
    }

    /**
     * Get a subscription by name.
     */
    public function subscription(string $name = 'default'): ?Subscription
    {
        /** @var Subscription|null */
        return $this->subscriptions()->where('name', $name)->first();
    }

    /**
     * Determine if the billable entity has a valid subscription.
     */
    public function subscribed(string $name = 'default', Plan|int|string|null $plan = null): bool
    {
        $subscription = $this->subscription($name);

        if ($subscription === null || ! $subscription->valid()) {
            return false;
        }

        if ($plan === null) {
            return true;
        }

        if ($plan instanceof Plan) {
            return $subscription->plan_id === $plan->id;
        }

        if (is_int($plan)) {
            return $subscription->plan_id === $plan;
        }

        return $subscription->plan?->slug === $plan;
    }

    /**
     * Determine if the billable entity is subscribed to a specific plan by slug.
     */
    public function subscribedToProduct(string $planSlug, string $name = 'default'): bool
    {
        $subscription = $this->subscription($name);

        if ($subscription === null || ! $subscription->valid()) {
            return false;
        }

        return $subscription->plan?->slug === $planSlug;
    }

    /**
     * Determine if the billable entity is subscribed to a specific plan.
     */
    public function subscribedToPlan(int|string $planId, string $name = 'default'): bool
    {
        $subscription = $this->subscription($name);

        if ($subscription === null || ! $subscription->valid()) {
            return false;
        }

        if (is_string($planId)) {
            return $subscription->plan?->slug === $planId;
        }

        return $subscription->plan_id === $planId;
    }

    /**
     * Determine if the billable entity is on trial.
     */
    public function onTrial(string $name = 'default'): bool
    {
        return $this->subscription($name)?->onTrial() ?? false;
    }

    /**
     * Determine if the billable entity has an expired trial.
     */
    public function hasExpiredTrial(string $name = 'default'): bool
    {
        return $this->subscription($name)?->hasExpiredTrial() ?? false;
    }

    /**
     * Determine if the billable entity is on a grace period.
     */
    public function onGracePeriod(string $name = 'default'): bool
    {
        return $this->subscription($name)?->onGracePeriod() ?? false;
    }

    /**
     * Begin creating a new subscription.
     */
    public function newSubscription(string $name, Plan|int|string $plan): SubscriptionBuilderService
    {
        if (is_string($plan)) {
            /** @var class-string<Plan> $planModel */
            $planModel = config('billing.models.plan', Plan::class);
            $plan = $planModel::where('slug', $plan)->firstOrFail();
        } elseif (is_int($plan)) {
            /** @var class-string<Plan> $planModel */
            $planModel = config('billing.models.plan', Plan::class);
            $plan = $planModel::findOrFail($plan);
        }

        return new SubscriptionBuilderService($this, $name, $plan);
    }

    /**
     * Make a one-time charge.
     *
     * @param  array<string, mixed>  $options
     */
    public function charge(int $amount, array $options = []): Payment
    {
        return $this->billing()->charge($this, $amount, $options);
    }

    /**
     * Create a payment intent.
     *
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string|int, token: string, checkout_url: string, status: string}
     */
    public function pay(int $amount, array $options = []): array
    {
        return $this->billing()->createPaymentIntent($this, $amount, $options);
    }

    /**
     * Get the checkout URL for a payment.
     *
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(int $amount, array $options = []): string
    {
        return $this->billing()->getCheckoutUrl($this, $amount, $options);
    }

    /**
     * Create the billable entity as a customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function createAsCustomer(array $options = []): string
    {
        return $this->billing()->createCustomer($this, $options);
    }

    /**
     * Update the customer in the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function updateCustomer(array $options = []): void
    {
        $this->billing()->updateCustomer($this, $options);
    }

    /**
     * Sync the customer with the billing provider.
     *
     * @param  array<string, mixed>  $options
     */
    public function syncCustomer(array $options = []): void
    {
        if ($this->billing_provider_id === null) {
            $this->createAsCustomer($options);
        } else {
            $this->updateCustomer($options);
        }
    }

    /**
     * Determine if the billable entity has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()->active()->exists();
    }

    /**
     * Get all active subscriptions.
     *
     * @return MorphMany<Subscription, $this>
     */
    public function activeSubscriptions(): MorphMany
    {
        return $this->subscriptions()->active();
    }

    /**
     * Get the current plan for a subscription.
     */
    public function currentPlan(string $name = 'default'): ?Plan
    {
        return $this->subscription($name)?->plan;
    }

    /**
     * Get the billing portal URL.
     */
    public function billingPortalUrl(): ?string
    {
        return null;
    }

    /**
     * Get the tax rates for the billable entity.
     *
     * @return array<int, string>
     */
    public function taxRates(): array
    {
        return [];
    }

    /**
     * Get the billable entity's name for billing purposes.
     */
    public function getBillingName(): string
    {
        /** @var string|null $name */
        $name = $this->getAttribute('name');

        if ($name !== null) {
            return $name;
        }

        /** @var string|null $firstName */
        $firstName = $this->getAttribute('first_name') ?? '';

        /** @var string|null $lastName */
        $lastName = $this->getAttribute('last_name') ?? '';

        return mb_trim($firstName.' '.$lastName);
    }

    /**
     * Get the billable entity's email for billing purposes.
     */
    public function getBillingEmail(): string
    {
        return $this->getAttribute('email') ?? '';
    }

    /**
     * Get the billable entity's phone for billing purposes.
     */
    public function getBillingPhone(): ?string
    {
        /** @var string|null */
        return $this->getAttribute('phone');
    }

    /**
     * Get the billing manager instance.
     */
    protected function billing(): BillingManager
    {
        /** @var BillingManager */
        return app(BillingManager::class);
    }
}
