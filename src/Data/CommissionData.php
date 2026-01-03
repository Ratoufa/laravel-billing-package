<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Data;

final readonly class CommissionData
{
    public function __construct(
        public int $grossAmount,
        public float $commissionRate,
        public int $commissionAmount,
        public int $netAmount,
        public string $currency = 'XOF',
    ) {}

    /**
     * Calculate commission data from an amount and rate.
     */
    public static function calculate(int $amount, float $rate, string $currency = 'XOF'): self
    {
        $commissionAmount = (int) round($amount * $rate);
        $netAmount = $amount - $commissionAmount;

        return new self(
            grossAmount: $amount,
            commissionRate: $rate,
            commissionAmount: $commissionAmount,
            netAmount: $netAmount,
            currency: $currency,
        );
    }

    /**
     * Convert to array.
     *
     * @return array{gross_amount: int, commission_rate: float, commission_amount: int, net_amount: int, currency: string}
     */
    public function toArray(): array
    {
        return [
            'gross_amount' => $this->grossAmount,
            'commission_rate' => $this->commissionRate,
            'commission_amount' => $this->commissionAmount,
            'net_amount' => $this->netAmount,
            'currency' => $this->currency,
        ];
    }
}
