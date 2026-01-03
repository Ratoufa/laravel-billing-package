<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Exceptions;

final class CustomerNotFoundException extends BillingException
{
    public static function forBillable(object $billable): self
    {
        $class = $billable::class;
        $id = method_exists($billable, 'getKey') ? $billable->getKey() : 'unknown';

        return new self(sprintf('Customer not found for %s:%s', $class, $id));
    }

    public static function withId(string $customerId): self
    {
        return new self('Customer not found with ID: '.$customerId);
    }
}
