<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Data;

final readonly class CheckoutData
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public int $amount,
        public string $currency,
        public string $description,
        public ?string $callbackUrl = null,
        public ?string $returnUrl = null,
        public ?int $subscriptionId = null,
        public array $metadata = [],
    ) {}

    /**
     * Convert to array for API requests.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'amount' => $this->amount,
            'currency' => $this->currency,
            'description' => $this->description,
            'callback_url' => $this->callbackUrl,
            'return_url' => $this->returnUrl,
            'subscription_id' => $this->subscriptionId,
            'metadata' => $this->metadata,
        ], fn (string|int|array|null $value): bool => $value !== null);
    }
}
