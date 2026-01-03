<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum PayoutMethodEnum: string
{
    case MobileMoney = 'mobile_money';
    case BankTransfer = 'bank_transfer';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.payout_method.'.$this->value);
    }
}
