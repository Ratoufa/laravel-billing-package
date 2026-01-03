<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum TransactionStatusEnum: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * Determine if the transaction is complete.
     */
    public function isComplete(): bool
    {
        return $this === self::Completed;
    }

    /**
     * Determine if the transaction is awaiting payout.
     */
    public function isAwaitingPayout(): bool
    {
        return $this === self::Completed;
    }

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.transaction_status.'.$this->value);
    }
}
