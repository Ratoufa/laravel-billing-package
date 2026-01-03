<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\Concerns\Commissionable;
use Ratoufa\Billing\Contracts\CommissionableContract;
use Ratoufa\Billing\Data\CommissionData;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;

/**
 * @property int $id
 * @property string $name
 * @property string|null $payout_phone
 * @property string|null $payout_name
 * @property float $commission_rate
 */
final class Organization extends Model implements CommissionableContract
{
    use Commissionable;

    protected $guarded = [];

    protected $casts = [
        'commission_rate' => 'float',
    ];

    public function getCommissionRate(): float
    {
        return $this->commission_rate ?? 0.10;
    }

    public function setCommissionRate(float $rate): void
    {
        $this->update(['commission_rate' => $rate]);
    }

    public function getPayoutMethod(): string
    {
        return 'mobile_money';
    }

    public function calculateCommission(int $amount): CommissionData
    {
        return CommissionData::calculate($amount, $this->getCommissionRate());
    }

    public function createSale(int $amount, array $options = []): Transaction
    {
        $commission = $this->calculateCommission($amount);

        return $this->recordTransaction($commission, $options);
    }

    public function getSaleCheckoutUrl(int $amount, array $options = []): string
    {
        return 'https://checkout.example.com/sale';
    }

    public function getAwaitingPayoutAmount(): int
    {
        return $this->pendingPayoutAmount();
    }

    public function getTotalEarnings(): int
    {
        return $this->totalEarnings();
    }

    public function requestPayout(): ?Payout
    {
        return null; // Simplified for testing
    }

    public function canRequestPayout(): bool
    {
        return $this->pendingPayoutAmount() >= 1000;
    }
}
