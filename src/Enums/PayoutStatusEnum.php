<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum PayoutStatusEnum: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Determine if the payout is complete.
     */
    public function isComplete(): bool
    {
        return $this === self::Completed;
    }

    /**
     * Determine if the payout is still processing.
     */
    public function isProcessing(): bool
    {
        return $this === self::Processing || $this === self::Pending;
    }

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.payout_status.'.$this->value);
    }
}
