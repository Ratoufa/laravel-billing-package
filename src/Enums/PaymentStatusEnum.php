<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum PaymentStatusEnum: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * Determine if the payment was successful.
     */
    public function isSuccessful(): bool
    {
        return $this === self::Succeeded;
    }

    /**
     * Determine if the payment is still pending.
     */
    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    /**
     * Determine if the payment failed.
     */
    public function isFailed(): bool
    {
        return $this === self::Failed;
    }

    /**
     * Determine if the payment status is final (cannot change).
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Succeeded, self::Failed, self::Refunded], true);
    }

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.payment_status.'.$this->value);
    }
}
