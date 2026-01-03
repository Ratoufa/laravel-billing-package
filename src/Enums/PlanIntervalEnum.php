<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Enums;

enum PlanIntervalEnum: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return __('billing::enums.plan_interval.'.$this->value);
    }

    /**
     * Get the billing interval label (par jour, par mois, etc.).
     */
    public function billingLabel(int $intervalCount = 1): string
    {
        if ($intervalCount === 1) {
            return __('billing::enums.plan_interval.per_'.$this->value);
        }

        return __('billing::enums.plan_interval.every_'.$this->value, ['count' => $intervalCount]);
    }

    /**
     * Get the number of days in this interval.
     */
    public function days(int $intervalCount = 1): int
    {
        return match ($this) {
            self::Day => $intervalCount,
            self::Week => $intervalCount * 7,
            self::Month => $intervalCount * 30,
            self::Year => $intervalCount * 365,
        };
    }
}
