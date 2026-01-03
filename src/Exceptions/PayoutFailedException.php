<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Exceptions;

final class PayoutFailedException extends BillingException
{
    public static function insufficientFunds(int $available, int $requested): self
    {
        return new self(sprintf('Insufficient funds: requested %d, available %d', $requested, $available));
    }

    public static function belowMinimum(int $amount, int $minimum): self
    {
        return new self(sprintf('Payout amount %d is below minimum of %d', $amount, $minimum));
    }

    public static function missingPayoutDetails(): self
    {
        return new self('Missing payout details (phone number or bank account)');
    }
}
