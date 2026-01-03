<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum SubscriptionStatusEnum: string
{
    case Active = 'active';
    case Trialing = 'trialing';
    case PastDue = 'past_due';
    case Cancelled = 'cancelled';
    case Paused = 'paused';
    case Incomplete = 'incomplete';

    /**
     * Determine if the subscription is active.
     */
    public function isActive(): bool
    {
        return $this === self::Active || $this === self::Trialing;
    }

    /**
     * Determine if the subscription can be cancelled.
     */
    public function canBeCancelled(): bool
    {
        return in_array($this, [self::Active, self::Trialing, self::PastDue, self::Paused], true);
    }

    /**
     * Determine if the subscription can be resumed.
     */
    public function canBeResumed(): bool
    {
        return $this === self::Cancelled || $this === self::Paused;
    }

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.subscription_status.'.$this->value);
    }
}
