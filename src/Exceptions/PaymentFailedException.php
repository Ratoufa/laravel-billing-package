<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Exceptions;

final class PaymentFailedException extends BillingException
{
    public static function invalidProvider(string $provider): self
    {
        return new self('Invalid billing provider: '.$provider);
    }

    public static function unsupportedOperation(string $operation): self
    {
        return new self('Unsupported operation: '.$operation);
    }
}
