<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;
use Ratoufa\Billing\Enums\PayoutMethodEnum;
use Ratoufa\Billing\Enums\PayoutStatusEnum;

/**
 * @property int $id
 * @property int $organization_id
 * @property string|null $provider
 * @property string|null $provider_payout_id
 * @property int $amount
 * @property string $currency
 * @property string $method
 * @property string|null $recipient_phone
 * @property string|null $recipient_name
 * @property string $status
 * @property int $transactions_count
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $processed_at
 * @property string|null $failed_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static Builder<Payout> pending()
 * @method static Builder<Payout> completed()
 * @method static Builder<Payout> forOrganization(int $organizationId)
 */
final class Payout extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'provider',
        'provider_payout_id',
        'amount',
        'currency',
        'method',
        'recipient_phone',
        'recipient_name',
        'status',
        'transactions_count',
        'period_start',
        'period_end',
        'metadata',
        'processed_at',
        'failed_reason',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'XOF',
        'method' => 'mobile_money',
        'transactions_count' => 0,
    ];

    #[Override]
    public function getTable(): string
    {
        /** @var string */
        return config('billing.tables.payouts', 'billing_payouts');
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function organization(): BelongsTo
    {
        /** @var class-string<Model> $organizationModel */
        $organizationModel = config('billing.models.merchant', 'App\\Models\\Organization');

        return $this->belongsTo($organizationModel, 'organization_id');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getStatusEnum(): PayoutStatusEnum
    {
        return PayoutStatusEnum::from($this->status);
    }

    public function getMethodEnum(): PayoutMethodEnum
    {
        return PayoutMethodEnum::from($this->method);
    }

    public function isPending(): bool
    {
        return $this->status === PayoutStatusEnum::Pending->value;
    }

    public function isProcessing(): bool
    {
        return $this->status === PayoutStatusEnum::Processing->value;
    }

    public function isCompleted(): bool
    {
        return $this->status === PayoutStatusEnum::Completed->value;
    }

    public function isFailed(): bool
    {
        return $this->status === PayoutStatusEnum::Failed->value;
    }

    public function markAsProcessing(string $providerPayoutId): self
    {
        $this->update([
            'status' => PayoutStatusEnum::Processing->value,
            'provider_payout_id' => $providerPayoutId,
        ]);

        return $this;
    }

    public function markAsCompleted(): self
    {
        $this->update([
            'status' => PayoutStatusEnum::Completed->value,
            'processed_at' => now(),
        ]);

        return $this;
    }

    public function markAsFailed(string $reason): self
    {
        $this->update([
            'status' => PayoutStatusEnum::Failed->value,
            'failed_reason' => $reason,
        ]);

        return $this;
    }

    /**
     * @param  Builder<Payout>  $query
     * @return Builder<Payout>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PayoutStatusEnum::Pending->value);
    }

    /**
     * @param  Builder<Payout>  $query
     * @return Builder<Payout>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', PayoutStatusEnum::Completed->value);
    }

    /**
     * @param  Builder<Payout>  $query
     * @return Builder<Payout>
     */
    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 0, ',', ' ').' '.$this->currency;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transactions_count' => 'integer',
            'metadata' => 'array',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
