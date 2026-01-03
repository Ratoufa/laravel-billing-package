<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Data;

use Illuminate\Database\Eloquent\Model;

final readonly class CustomerData
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $email,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?string $phone = null,
        public array $metadata = [],
    ) {}

    /**
     * Create a CustomerData instance from a billable model.
     */
    public static function fromBillable(Model $billable): self
    {
        /** @var string $email */
        $email = $billable->getAttribute('email') ?? '';

        /** @var string|null $firstName */
        $firstName = $billable->getAttribute('first_name')
            ?? $billable->getAttribute('name')
            ?? null;

        /** @var string|null $lastName */
        $lastName = $billable->getAttribute('last_name');

        /** @var string|null $phone */
        $phone = $billable->getAttribute('phone');

        return new self(
            email: $email,
            firstName: $firstName,
            lastName: $lastName,
            phone: $phone,
        );
    }

    /**
     * Get the full name.
     */
    public function fullName(): string
    {
        return mb_trim(($this->firstName ?? '').' '.($this->lastName ?? ''));
    }

    /**
     * Convert to array for API requests.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'firstname' => $this->firstName,
            'lastname' => $this->lastName,
            'phone' => $this->phone,
            'metadata' => $this->metadata,
        ];
    }
}
