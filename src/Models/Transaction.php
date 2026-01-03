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
use Ratoufa\Billing\Enums\TransactionStatusEnum;

/**
 * @property int $id
 * @property int $organization_id
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string|null $provider
 * @property string|null $provider_transaction_id
 * @property string|null $transactionable_type
 * @property int|null $transactionable_id
 * @property int $gross_amount
 * @property float $commission_rate
 * @property int $commission_amount
 * @property int $net_amount
 * @property string $currency
 * @property string $status
 * @property string|null $payout_mode
 * @property int|null $payout_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static Builder<Transaction> completed()
 * @method static Builder<Transaction> pending()
 * @method static Builder<Transaction> forOrganization(int $organizationId)
 * @method static Builder<Transaction> awaitingPayout()
 */
final class Transaction extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'customer_email',
        'customer_phone',
        'provider',
        'provider_transaction_id',
        'transactionable_type',
        'transactionable_id',
        'gross_amount',
        'commission_rate',
        'commission_amount',
        'net_amount',
        'currency',
        'status',
        'payout_mode',
        'payout_id',
        'metadata',
        'paid_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'XOF',
    ];

    #[Override]
    public function getTable(): string
    {
        /** @var string */
        return config('billing.tables.transactions', 'billing_transactions');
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
     * @return MorphTo<Model, $this>
     */
    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Payout, $this>
     */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function getStatusEnum(): TransactionStatusEnum
    {
        return TransactionStatusEnum::from($this->status);
    }

    public function isPending(): bool
    {
        return $this->status === TransactionStatusEnum::Pending->value;
    }

    public function isCompleted(): bool
    {
        return $this->status === TransactionStatusEnum::Completed->value;
    }

    public function markAsCompleted(): self
    {
        $this->update([
            'status' => TransactionStatusEnum::Completed->value,
            'paid_at' => now(),
        ]);

        return $this;
    }

    public function markAsFailed(): self
    {
        $this->update(['status' => TransactionStatusEnum::Failed->value]);

        return $this;
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', TransactionStatusEnum::Completed->value);
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TransactionStatusEnum::Pending->value);
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeAwaitingPayout(Builder $query): Builder
    {
        return $query->completed()->whereNull('payout_id');
    }

    public function getFormattedGrossAmountAttribute(): string
    {
        return number_format($this->gross_amount, 0, ',', ' ').' '.$this->currency;
    }

    public function getFormattedNetAmountAttribute(): string
    {
        return number_format($this->net_amount, 0, ',', ' ').' '.$this->currency;
    }

    public function getFormattedCommissionAttribute(): string
    {
        return number_format($this->commission_amount, 0, ',', ' ').' '.$this->currency;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'commission_rate' => 'decimal:4',
            'commission_amount' => 'integer',
            'net_amount' => 'integer',
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
