<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Concerns;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Ratoufa\Billing\Data\CommissionData;
use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Enums\PayoutStatusEnum;
use Ratoufa\Billing\Enums\TransactionStatusEnum;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;

/**
 * Trait for models that can receive commissions (e.g., Organizations, Sellers).
 *
 * @property string|null $payout_phone
 * @property string|null $payout_name
 */
trait Commissionable
{
    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'organization_id');
    }

    /**
     * @return HasMany<Payout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class, 'organization_id');
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function completedTransactions(): Collection
    {
        return $this->transactions()
            ->where('status', TransactionStatusEnum::Completed->value)
            ->get();
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function transactionsAwaitingPayout(): Collection
    {
        return $this->transactions()
            ->where('status', TransactionStatusEnum::Completed->value)
            ->whereNull('payout_id')
            ->get();
    }

    public function pendingPayoutAmount(): int
    {
        return (int) $this->transactions()
            ->where('status', TransactionStatusEnum::Completed->value)
            ->whereNull('payout_id')
            ->sum('net_amount');
    }

    public function totalEarnings(): int
    {
        return (int) $this->transactions()
            ->where('status', TransactionStatusEnum::Completed->value)
            ->sum('net_amount');
    }

    public function totalPaidOut(): int
    {
        return (int) $this->payouts()
            ->where('status', PayoutStatusEnum::Completed->value)
            ->sum('amount');
    }

    /**
     * Record a new transaction with commission.
     *
     * @param  array<string, mixed>  $options
     */
    public function recordTransaction(CommissionData $commission, array $options = []): Transaction
    {
        /** @var Transaction */
        return $this->transactions()->create([
            'customer_email' => $options['customer_email'] ?? null,
            'customer_phone' => $options['customer_phone'] ?? null,
            'provider' => $options['provider'] ?? null,
            'provider_transaction_id' => $options['provider_transaction_id'] ?? null,
            'transactionable_type' => $options['transactionable_type'] ?? null,
            'transactionable_id' => $options['transactionable_id'] ?? null,
            'gross_amount' => $commission->grossAmount,
            'commission_rate' => $commission->commissionRate,
            'commission_amount' => $commission->commissionAmount,
            'net_amount' => $commission->netAmount,
            'currency' => $commission->currency,
            'status' => TransactionStatusEnum::Pending->value,
            'payout_mode' => $options['payout_mode'] ?? config('billing.marketplace.payout.mode', 'instant'),
            'metadata' => $options['metadata'] ?? null,
        ]);
    }

    /**
     * Create a payout for pending transactions.
     *
     * @param  array<string, mixed>  $options
     */
    public function createPayout(PayoutData $payoutData, array $options = []): Payout
    {
        $transactions = $this->transactionsAwaitingPayout();

        /** @var Payout $payout */
        $payout = $this->payouts()->create([
            'provider' => $options['provider'] ?? config('billing.default'),
            'amount' => $payoutData->amount,
            'currency' => $payoutData->currency,
            'method' => $payoutData->method->value,
            'recipient_phone' => $payoutData->recipientPhone ?? $this->payout_phone,
            'recipient_name' => $payoutData->recipientName ?? $this->payout_name,
            'status' => PayoutStatusEnum::Pending->value,
            'transactions_count' => $transactions->count(),
            'period_start' => $payoutData->periodStart,
            'period_end' => $payoutData->periodEnd,
            'metadata' => $payoutData->metadata,
        ]);

        // Link transactions to this payout
        $transactions->each(function (Transaction $transaction) use ($payout): void {
            $transaction->update(['payout_id' => $payout->id]);
        });

        return $payout;
    }

    /**
     * Get the latest payout.
     */
    public function latestPayout(): ?Payout
    {
        return $this->payouts()->latest()->first();
    }

    /**
     * Check if this organization has pending payouts.
     */
    public function hasPendingPayout(): bool
    {
        return $this->payouts()
            ->whereIn('status', [PayoutStatusEnum::Pending->value, PayoutStatusEnum::Processing->value])
            ->exists();
    }

    /**
     * Get the payout phone number.
     */
    public function getPayoutPhone(): ?string
    {
        return $this->payout_phone ?? null;
    }

    /**
     * Get the payout recipient name.
     */
    public function getPayoutName(): ?string
    {
        return $this->payout_name ?? null;
    }
}
