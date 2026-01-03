<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

use Ratoufa\Billing\Data\CommissionData;

final class CommissionCalculator
{
    private float $defaultRate;

    private int $minPayoutAmount;

    public function __construct()
    {
        /** @var float $rate */
        $rate = config('billing.marketplace.commission.default_rate', 0.10);
        $this->defaultRate = $rate;

        /** @var int $min */
        $min = config('billing.marketplace.commission.min_payout_amount', 1000);
        $this->minPayoutAmount = $min;
    }

    /**
     * Calculate commission for a given gross amount.
     */
    public function calculate(int $grossAmount, ?float $rate = null, string $currency = 'XOF'): CommissionData
    {
        $commissionRate = $rate ?? $this->defaultRate;
        $commissionAmount = (int) round($grossAmount * $commissionRate);
        $netAmount = $grossAmount - $commissionAmount;

        return new CommissionData(
            grossAmount: $grossAmount,
            commissionRate: $commissionRate,
            commissionAmount: $commissionAmount,
            netAmount: $netAmount,
            currency: $currency,
        );
    }

    /**
     * Calculate commission with a fixed amount instead of percentage.
     */
    public function calculateWithFixedFee(int $grossAmount, int $fixedFee, string $currency = 'XOF'): CommissionData
    {
        $commissionAmount = min($fixedFee, $grossAmount);
        $netAmount = $grossAmount - $commissionAmount;

        // Calculate the effective rate for record-keeping
        $effectiveRate = $grossAmount > 0 ? $commissionAmount / $grossAmount : 0.0;

        return new CommissionData(
            grossAmount: $grossAmount,
            commissionRate: $effectiveRate,
            commissionAmount: $commissionAmount,
            netAmount: $netAmount,
            currency: $currency,
        );
    }

    /**
     * Calculate commission with tiered rates.
     *
     * @param  array<int, float>  $tiers  Array of [threshold => rate] pairs, sorted ascending by threshold
     */
    public function calculateWithTiers(int $grossAmount, array $tiers, string $currency = 'XOF'): CommissionData
    {
        $rate = $this->defaultRate;

        // Find the applicable tier
        foreach ($tiers as $threshold => $tierRate) {
            if ($grossAmount >= $threshold) {
                $rate = $tierRate;
            }
        }

        return $this->calculate($grossAmount, $rate, $currency);
    }

    /**
     * Check if an amount meets the minimum payout threshold.
     */
    public function meetsMinimumPayout(int $amount): bool
    {
        return $amount >= $this->minPayoutAmount;
    }

    /**
     * Get the minimum payout amount.
     */
    public function getMinimumPayoutAmount(): int
    {
        return $this->minPayoutAmount;
    }

    /**
     * Get the default commission rate.
     */
    public function getDefaultRate(): float
    {
        return $this->defaultRate;
    }

    /**
     * Set a custom default rate.
     */
    public function setDefaultRate(float $rate): self
    {
        $this->defaultRate = $rate;

        return $this;
    }

    /**
     * Set a custom minimum payout amount.
     */
    public function setMinimumPayoutAmount(int $amount): self
    {
        $this->minPayoutAmount = $amount;

        return $this;
    }
}
