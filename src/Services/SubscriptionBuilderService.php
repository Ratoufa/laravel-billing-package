<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Contracts\SubscriptionBuilderContract;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Models\Plan;
use Ratoufa\Billing\Models\Subscription;

final class SubscriptionBuilderService implements SubscriptionBuilderContract
{
    private ?int $trialDays = null;

    private ?DateTimeInterface $trialEndsAt = null;

    private bool $skipTrial = false;

    /**
     * @var array<string, mixed>
     */
    private array $metadata = [];

    private int $quantity = 1;

    public function __construct(
        private readonly Model $billable,
        private readonly string $name,
        private readonly Plan $plan,
    ) {
        if ($plan->hasTrial()) {
            $this->trialDays = $plan->trial_days;
        }
    }

    public function trialDays(int $days): static
    {
        $this->trialDays = $days;

        return $this;
    }

    public function trialUntil(DateTimeInterface $date): static
    {
        $this->trialEndsAt = $date;

        return $this;
    }

    public function skipTrial(): static
    {
        $this->skipTrial = true;
        $this->trialDays = null;
        $this->trialEndsAt = null;

        return $this;
    }

    public function withCoupon(string $coupon): static
    {
        return $this;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function withMetadata(array $metadata): static
    {
        $this->metadata = array_merge($this->metadata, $metadata);

        return $this;
    }

    public function quantity(int $quantity): static
    {
        $this->quantity = max(1, $quantity);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function create(array $options = []): Subscription
    {
        $billing = $this->billing();
        $provider = $billing->provider();

        $billing->createCustomer($this->billable, $options);

        $trialEndsAt = $this->getTrialEndsAt();
        $isOnTrial = $trialEndsAt instanceof Carbon;

        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        $subscription = $subscriptionModel::create([
            'billable_type' => $this->billable::class,
            'billable_id' => $this->billable->getKey(),
            'name' => $this->name,
            'plan_id' => $this->plan->id,
            'provider' => $provider->name(),
            'status' => $isOnTrial ? SubscriptionStatusEnum::Trialing->value : SubscriptionStatusEnum::Incomplete->value,
            'quantity' => $this->quantity,
            'trial_ends_at' => $trialEndsAt,
            'current_period_start' => $isOnTrial ? $trialEndsAt : now(),
            'current_period_end' => $isOnTrial
                ? $this->plan->calculateNextBillingDate($trialEndsAt)
                : $this->plan->calculateNextBillingDate(),
            'metadata' => $this->metadata,
        ]);

        if ($isOnTrial) {
            return $subscription;
        }

        return $this->chargeForSubscription($subscription, $options);
    }

    public function createWithoutPayment(): Subscription
    {
        $billing = $this->billing();
        $provider = $billing->provider();

        $billing->createCustomer($this->billable);

        $trialEndsAt = $this->getTrialEndsAt();

        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        return $subscriptionModel::create([
            'billable_type' => $this->billable::class,
            'billable_id' => $this->billable->getKey(),
            'name' => $this->name,
            'plan_id' => $this->plan->id,
            'provider' => $provider->name(),
            'status' => $trialEndsAt instanceof Carbon ? SubscriptionStatusEnum::Trialing->value : SubscriptionStatusEnum::Active->value,
            'quantity' => $this->quantity,
            'trial_ends_at' => $trialEndsAt,
            'current_period_start' => now(),
            'current_period_end' => $this->plan->calculateNextBillingDate(),
            'metadata' => $this->metadata,
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(array $options = []): string
    {
        $billing = $this->billing();

        $billing->createCustomer($this->billable);

        $subscription = $this->createPendingSubscription();

        return $billing->getCheckoutUrl(
            $this->billable,
            $this->plan->price * $this->quantity,
            array_merge($options, [
                'subscription_id' => $subscription->id,
                'description' => 'Subscription to '.$this->plan->name,
                'metadata' => array_merge($this->metadata, [
                    'subscription_id' => $subscription->id,
                    'plan_id' => $this->plan->id,
                ]),
            ])
        );
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string|int, token: string, checkout_url: string, status: string}
     */
    public function getPaymentIntent(array $options = []): array
    {
        $billing = $this->billing();

        $billing->createCustomer($this->billable);

        $subscription = $this->createPendingSubscription();

        return $billing->createPaymentIntent(
            $this->billable,
            $this->plan->price * $this->quantity,
            array_merge($options, [
                'subscription_id' => $subscription->id,
                'description' => 'Subscription to '.$this->plan->name,
                'metadata' => array_merge($this->metadata, [
                    'subscription_id' => $subscription->id,
                    'plan_id' => $this->plan->id,
                ]),
            ])
        );
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function chargeForSubscription(Subscription $subscription, array $options = []): Subscription
    {
        $billing = $this->billing();

        $paymentIntent = $billing->createPaymentIntent(
            $this->billable,
            $this->plan->price * $this->quantity,
            array_merge($options, [
                'subscription_id' => $subscription->id,
                'description' => 'Subscription to '.$this->plan->name,
                'metadata' => array_merge($this->metadata, [
                    'subscription_id' => $subscription->id,
                    'plan_id' => $this->plan->id,
                ]),
            ])
        );

        $subscription->update([
            'metadata' => array_merge($subscription->metadata ?? [], [
                'pending_payment_intent' => $paymentIntent['transaction_id'] ?? null,
                'checkout_url' => $paymentIntent['checkout_url'] ?? null,
            ]),
        ]);

        return $subscription;
    }

    private function createPendingSubscription(): Subscription
    {
        $billing = $this->billing();
        $provider = $billing->provider();

        $trialEndsAt = $this->getTrialEndsAt();

        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        return $subscriptionModel::create([
            'billable_type' => $this->billable::class,
            'billable_id' => $this->billable->getKey(),
            'name' => $this->name,
            'plan_id' => $this->plan->id,
            'provider' => $provider->name(),
            'status' => SubscriptionStatusEnum::Incomplete->value,
            'quantity' => $this->quantity,
            'trial_ends_at' => $trialEndsAt,
            'metadata' => $this->metadata,
        ]);
    }

    private function getTrialEndsAt(): ?Carbon
    {
        if ($this->skipTrial) {
            return null;
        }

        if ($this->trialEndsAt instanceof DateTimeInterface) {
            return Carbon::parse($this->trialEndsAt);
        }

        if ($this->trialDays !== null && $this->trialDays > 0) {
            return Carbon::now()->addDays($this->trialDays);
        }

        return null;
    }

    private function billing(): BillingManager
    {
        /** @var BillingManager */
        return app(BillingManager::class);
    }
}
