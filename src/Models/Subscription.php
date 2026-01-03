<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;
use Override;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Events\SubscriptionCancelled;
use Ratoufa\Billing\Events\SubscriptionCreated;
use Ratoufa\Billing\Events\SubscriptionResumed;
use Ratoufa\Billing\Events\SubscriptionSwapped;

/**
 * @property int $id
 * @property string $billable_type
 * @property int $billable_id
 * @property string $name
 * @property int $plan_id
 * @property string|null $provider
 * @property string|null $provider_subscription_id
 * @property string $status
 * @property int $quantity
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $ends_at
 * @property Carbon|null $paused_at
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Plan $plan
 * @property-read Model $billable
 *
 * @method static Builder<Subscription> active()
 * @method static Builder<Subscription> needsRenewal()
 * @method static Builder<Subscription> pastDue()
 * @method static Builder<Subscription> expiringSoon(int $days = 3)
 */
final class Subscription extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'billable_type',
        'billable_id',
        'name',
        'plan_id',
        'provider',
        'provider_subscription_id',
        'status',
        'quantity',
        'trial_ends_at',
        'current_period_start',
        'current_period_end',
        'ends_at',
        'paused_at',
        'metadata',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'incomplete',
        'quantity' => 1,
    ];

    #[Override]
    public function getTable(): string
    {
        /** @var string */
        return config('billing.tables.subscriptions', 'billing_subscriptions');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        /** @var class-string<Plan> $planModel */
        $planModel = config('billing.models.plan', Plan::class);

        return $this->belongsTo($planModel);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        return $this->hasMany($paymentModel);
    }

    public function getStatusEnum(): SubscriptionStatusEnum
    {
        return SubscriptionStatusEnum::from($this->status);
    }

    public function valid(): bool
    {
        if ($this->active()) {
            return true;
        }

        if ($this->onTrial()) {
            return true;
        }

        return $this->onGracePeriod();
    }

    public function active(): bool
    {
        return $this->status === SubscriptionStatusEnum::Active->value
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function onTrial(): bool
    {
        return $this->status === SubscriptionStatusEnum::Trialing->value
            && $this->trial_ends_at?->isFuture() === true;
    }

    public function hasExpiredTrial(): bool
    {
        return $this->trial_ends_at?->isPast() ?? false;
    }

    public function onGracePeriod(): bool
    {
        return $this->cancelled() && $this->ends_at?->isFuture() === true;
    }

    public function cancelled(): bool
    {
        return $this->status === SubscriptionStatusEnum::Cancelled->value || $this->ends_at !== null;
    }

    public function pastDue(): bool
    {
        return $this->status === SubscriptionStatusEnum::PastDue->value;
    }

    public function paused(): bool
    {
        return $this->status === SubscriptionStatusEnum::Paused->value || $this->paused_at !== null;
    }

    public function incomplete(): bool
    {
        return $this->status === SubscriptionStatusEnum::Incomplete->value;
    }

    public function recurring(): bool
    {
        return ! $this->cancelled() && ! $this->paused() && ! $this->onTrial();
    }

    public function cancel(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Cancelled->value,
            'ends_at' => $this->onTrial() ? now() : $this->current_period_end,
        ]);

        event(new SubscriptionCancelled($this));

        return $this;
    }

    public function cancelNow(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Cancelled->value,
            'ends_at' => now(),
        ]);

        event(new SubscriptionCancelled($this));

        return $this;
    }

    public function resume(): self
    {
        if (! $this->onGracePeriod()) {
            throw new LogicException('Unable to resume subscription that is not within grace period.');
        }

        $this->update([
            'status' => SubscriptionStatusEnum::Active->value,
            'ends_at' => null,
        ]);

        event(new SubscriptionResumed($this));

        return $this;
    }

    public function pause(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Paused->value,
            'paused_at' => now(),
        ]);

        return $this;
    }

    public function unpause(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Active->value,
            'paused_at' => null,
        ]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function swap(Plan|int|string $plan, array $options = []): self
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

        $oldPlan = $this->plan;

        $this->update([
            'plan_id' => $plan->id,
            'status' => SubscriptionStatusEnum::Active->value,
        ]);

        event(new SubscriptionSwapped($this, $oldPlan, $plan));

        /** @var self */
        return $this->fresh();
    }

    public function activate(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Active->value,
            'current_period_start' => now(),
            'current_period_end' => $this->plan->calculateNextBillingDate(),
        ]);

        return $this;
    }

    public function markAsPastDue(): self
    {
        $this->update(['status' => SubscriptionStatusEnum::PastDue->value]);

        return $this;
    }

    public function extendBillingCycle(): self
    {
        $this->update([
            'status' => SubscriptionStatusEnum::Active->value,
            'current_period_start' => $this->current_period_end ?? now(),
            'current_period_end' => $this->plan->calculateNextBillingDate($this->current_period_end),
        ]);

        return $this;
    }

    public function recordPayment(Payment $payment): self
    {
        $payment->update(['subscription_id' => $this->id]);

        return $this;
    }

    public function daysUntilRenewal(): int
    {
        if ($this->current_period_end === null) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->current_period_end, false));
    }

    public function needsRenewal(): bool
    {
        return $this->active()
            && $this->current_period_end !== null
            && $this->current_period_end->isPast();
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            SubscriptionStatusEnum::Active->value,
            SubscriptionStatusEnum::Trialing->value,
        ])->where(function (Builder $q): void {
            $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
        });
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeNeedsRenewal(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatusEnum::Active->value)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now());
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopePastDue(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatusEnum::PastDue->value);
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeExpiringSoon(Builder $query, int $days = 3): Builder
    {
        return $query->where('status', SubscriptionStatusEnum::Active->value)
            ->whereNotNull('current_period_end')
            ->whereBetween('current_period_end', [now(), now()->addDays($days)]);
    }

    #[Override]
    protected static function booted(): void
    {
        self::created(function (self $subscription): void {
            event(new SubscriptionCreated($subscription));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'ends_at' => 'datetime',
            'paused_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
