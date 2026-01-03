<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Override;
use Ratoufa\Billing\Enums\PaymentStatusEnum;

/**
 * @property int $id
 * @property string $billable_type
 * @property int $billable_id
 * @property int|null $subscription_id
 * @property string|null $provider
 * @property string|null $provider_payment_id
 * @property int $amount
 * @property string $currency
 * @property string $status
 * @property string|null $description
 * @property int $refunded_amount
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Subscription|null $subscription
 * @property-read Model $billable
 *
 * @method static Builder<Payment> successful()
 * @method static Builder<Payment> pending()
 * @method static Builder<Payment> failed()
 * @method static Builder<Payment> forProvider(string $provider)
 * @method static Builder<Payment> inPeriod(mixed $start, mixed $end)
 */
final class Payment extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'billable_type',
        'billable_id',
        'subscription_id',
        'provider',
        'provider_payment_id',
        'amount',
        'currency',
        'status',
        'description',
        'refunded_amount',
        'metadata',
        'paid_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'XOF',
        'refunded_amount' => 0,
    ];

    #[Override]
    public function getTable(): string
    {
        /** @var string */
        return config('billing.tables.payments', 'billing_payments');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        return $this->belongsTo($subscriptionModel);
    }

    public function getStatusEnum(): PaymentStatusEnum
    {
        return PaymentStatusEnum::from($this->status);
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatusEnum::Pending->value;
    }

    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatusEnum::Succeeded->value;
    }

    public function isFailed(): bool
    {
        return $this->status === PaymentStatusEnum::Failed->value;
    }

    public function isRefunded(): bool
    {
        return $this->status === PaymentStatusEnum::Refunded->value;
    }

    public function isPartiallyRefunded(): bool
    {
        return $this->refunded_amount > 0 && $this->refunded_amount < $this->amount;
    }

    public function markAsSucceeded(): self
    {
        $this->update([
            'status' => PaymentStatusEnum::Succeeded->value,
            'paid_at' => now(),
        ]);

        return $this;
    }

    public function markAsFailed(): self
    {
        $this->update(['status' => PaymentStatusEnum::Failed->value]);

        return $this;
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 0, ',', ' ').' '.$this->currency;
    }

    public function getNetAmountAttribute(): int
    {
        return $this->amount - $this->refunded_amount;
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', PaymentStatusEnum::Succeeded->value);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatusEnum::Pending->value);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', PaymentStatusEnum::Failed->value);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeForProvider(Builder $query, string $provider): Builder
    {
        return $query->where('provider', $provider);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeInPeriod(Builder $query, mixed $start, mixed $end): Builder
    {
        return $query->whereBetween('created_at', [$start, $end]);
    }

    #[Override]
    protected static function booted(): void
    {
        self::creating(function (self $payment): void {
            if ($payment->status === PaymentStatusEnum::Succeeded->value && $payment->paid_at === null) {
                $payment->paid_at = now();
            }
        });

        self::updating(function (self $payment): void {
            if ($payment->isDirty('status') && $payment->status === PaymentStatusEnum::Succeeded->value && $payment->paid_at === null) {
                $payment->paid_at = now();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'refunded_amount' => 'integer',
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
