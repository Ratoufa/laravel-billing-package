<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Ratoufa\Billing\Enums\PlanIntervalEnum;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property int $price
 * @property string $currency
 * @property string $interval
 * @property int $interval_count
 * @property int $trial_days
 * @property array<int, string>|null $features
 * @property array<string, mixed>|null $metadata
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 *
 * @method static Builder<Plan> active()
 * @method static Builder<Plan> ordered()
 */
final class Plan extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'description',
        'price',
        'currency',
        'interval',
        'interval_count',
        'trial_days',
        'features',
        'metadata',
        'is_active',
        'sort_order',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'XOF',
        'interval' => 'month',
        'interval_count' => 1,
        'trial_days' => 0,
        'is_active' => true,
        'sort_order' => 0,
    ];

    #[Override]
    public function getTable(): string
    {
        /** @var string */
        return config('billing.tables.plans', 'billing_plans');
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        return $this->hasMany($subscriptionModel);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('price');
    }

    public function isYearly(): bool
    {
        return $this->interval === PlanIntervalEnum::Year->value;
    }

    public function isMonthly(): bool
    {
        return $this->interval === PlanIntervalEnum::Month->value;
    }

    public function hasTrial(): bool
    {
        return $this->trial_days > 0;
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    public function getIntervalEnum(): PlanIntervalEnum
    {
        return PlanIntervalEnum::from($this->interval);
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, ',', ' ').' '.$this->currency;
    }

    public function getBillingIntervalAttribute(): string
    {
        return $this->getIntervalEnum()->billingLabel($this->interval_count);
    }

    public function calculateNextBillingDate(?DateTimeInterface $from = null): Carbon
    {
        $from = $from instanceof DateTimeInterface ? Carbon::parse($from) : Carbon::now();

        return match ($this->interval) {
            'day' => $from->addDays($this->interval_count),
            'week' => $from->addWeeks($this->interval_count),
            'month' => $from->addMonths($this->interval_count),
            'year' => $from->addYears($this->interval_count),
            default => $from->addMonths($this->interval_count),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'interval_count' => 'integer',
            'trial_days' => 'integer',
            'features' => 'array',
            'metadata' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
