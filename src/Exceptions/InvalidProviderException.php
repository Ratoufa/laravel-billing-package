<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Exceptions;

final class InvalidProviderException extends BillingException
{
    public static function notFound(string $provider): self
    {
        return new self(sprintf('Billing provider [%s] not found.', $provider));
    }

    public static function notConfigured(string $provider): self
    {
        return new self(sprintf('Billing provider [%s] is not properly configured.', $provider));
    }
}
