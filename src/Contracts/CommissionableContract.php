<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Ratoufa\Billing\Data\CommissionData;
use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;

interface CommissionableContract
{
    /**
     * Get all of the transactions for the commissionable entity.
     *
     * @return HasMany<Transaction, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function transactions(): HasMany;

    /**
     * Get all of the payouts for the commissionable entity.
     *
     * @return HasMany<Payout, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function payouts(): HasMany;

    /**
     * Get transactions awaiting payout.
     *
     * @return Collection<int, Transaction>
     */
    public function transactionsAwaitingPayout(): Collection;

    /**
     * Get the pending payout amount.
     */
    public function pendingPayoutAmount(): int;

    /**
     * Create a payout for pending transactions.
     *
     * @param  array<string, mixed>  $options
     */
    public function createPayout(PayoutData $payoutData, array $options = []): Payout;

    /**
     * Get the commission rate for this entity.
     */
    public function getCommissionRate(): float;

    /**
     * Set the commission rate for this entity.
     */
    public function setCommissionRate(float $rate): void;

    /**
     * Get the payout method (mobile_money, bank_transfer).
     */
    public function getPayoutMethod(): string;

    /**
     * Get the phone number for mobile money payouts.
     */
    public function getPayoutPhone(): ?string;

    /**
     * Get the recipient name for payouts.
     */
    public function getPayoutName(): ?string;

    /**
     * Calculate commission for an amount.
     */
    public function calculateCommission(int $amount): CommissionData;

    /**
     * Create a sale transaction.
     *
     * @param  array<string, mixed>  $options
     */
    public function createSale(int $amount, array $options = []): Transaction;

    /**
     * Get the checkout URL for a sale.
     *
     * @param  array<string, mixed>  $options
     */
    public function getSaleCheckoutUrl(int $amount, array $options = []): string;

    /**
     * Get the total amount awaiting payout.
     */
    public function getAwaitingPayoutAmount(): int;

    /**
     * Get the total earnings.
     */
    public function getTotalEarnings(): int;

    /**
     * Request a payout.
     */
    public function requestPayout(): ?Payout;

    /**
     * Determine if a payout can be requested.
     */
    public function canRequestPayout(): bool;

    /**
     * Check if this entity has a pending payout.
     */
    public function hasPendingPayout(): bool;
}
