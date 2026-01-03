<?php

declare(strict_types=1);

use Ratoufa\Billing\Enums\PlanIntervalEnum;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Models\Plan;
use Ratoufa\Billing\Models\Subscription;

describe('Plan Model', function (): void {
    it('can be created', function (): void {
        $plan = Plan::create([
            'name' => 'Pro Plan',
            'slug' => 'pro',
            'price' => 10000,
            'currency' => 'XOF',
            'interval' => 'month',
        ]);

        expect($plan)->toBeInstanceOf(Plan::class);
        expect($plan->name)->toBe('Pro Plan');
        expect($plan->price)->toBe(10000);
    });

    it('has correct defaults', function (): void {
        $plan = Plan::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 5000,
        ]);

        expect($plan->currency)->toBe('XOF');
        expect($plan->interval)->toBe('month');
        expect($plan->interval_count)->toBe(1);
        expect($plan->trial_days)->toBe(0);
        expect($plan->is_active)->toBeTrue();
    });

    it('can check if yearly', function (): void {
        $monthlyPlan = Plan::create([
            'name' => 'Monthly',
            'slug' => 'monthly',
            'price' => 5000,
            'interval' => 'month',
        ]);

        $yearlyPlan = Plan::create([
            'name' => 'Yearly',
            'slug' => 'yearly',
            'price' => 50000,
            'interval' => 'year',
        ]);

        expect($monthlyPlan->isYearly())->toBeFalse();
        expect($yearlyPlan->isYearly())->toBeTrue();
    });

    it('can get interval enum', function (): void {
        $plan = Plan::create([
            'name' => 'Test',
            'slug' => 'test',
            'price' => 5000,
            'interval' => 'month',
        ]);

        expect($plan->getIntervalEnum())->toBe(PlanIntervalEnum::Month);
    });

    it('can format price', function (): void {
        $plan = Plan::create([
            'name' => 'Test',
            'slug' => 'test',
            'price' => 10000,
            'currency' => 'XOF',
        ]);

        expect($plan->formatted_price)->toContain('10');
        expect($plan->formatted_price)->toContain('XOF');
    });

    it('has active scope', function (): void {
        Plan::create(['name' => 'Active', 'slug' => 'active', 'price' => 5000, 'is_active' => true]);
        Plan::create(['name' => 'Inactive', 'slug' => 'inactive', 'price' => 5000, 'is_active' => false]);

        expect(Plan::active()->count())->toBe(1);
    });
});

describe('Subscription Model', function (): void {
    beforeEach(function (): void {
        $this->plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 10000,
        ]);
    });

    it('can be created with plan', function (): void {
        $subscription = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'name' => 'default',
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        expect($subscription->plan_id)->toBe($this->plan->id);
        expect($subscription->status)->toBe('active');
    });

    it('can check active status', function (): void {
        $active = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        $cancelled = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 2,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Cancelled->value,
        ]);

        expect($active->active())->toBeTrue();
        expect($cancelled->active())->toBeFalse();
    });

    it('can check trialing status', function (): void {
        $trialing = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Trialing->value,
            'trial_ends_at' => now()->addDays(14),
        ]);

        expect($trialing->onTrial())->toBeTrue();
    });

    it('can be cancelled', function (): void {
        $subscription = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        $subscription->cancel();

        expect($subscription->status)->toBe(SubscriptionStatusEnum::Cancelled->value);
        expect($subscription->cancelled())->toBeTrue();
    });

    it('can be paused and resumed', function (): void {
        $subscription = Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        $subscription->pause();

        expect($subscription->paused())->toBeTrue();
        expect($subscription->paused_at)->not->toBeNull();

        $subscription->unpause();
        expect($subscription->active())->toBeTrue();
        expect($subscription->paused_at)->toBeNull();
    });

    it('has active scope', function (): void {
        Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 1,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        Subscription::create([
            'billable_type' => 'App\Models\User',
            'billable_id' => 2,
            'plan_id' => $this->plan->id,
            'status' => SubscriptionStatusEnum::Cancelled->value,
        ]);

        expect(Subscription::query()->active()->count())->toBe(1);
    });
});
