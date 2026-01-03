<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Data;

use DateTimeImmutable;
use Ratoufa\Billing\Enums\PayoutMethodEnum;

final readonly class PayoutData
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public int $amount,
        public string $currency,
        public PayoutMethodEnum $method,
        public ?string $recipientPhone = null,
        public ?string $recipientName = null,
        public ?string $recipientEmail = null,
        public ?DateTimeImmutable $periodStart = null,
        public ?DateTimeImmutable $periodEnd = null,
        public ?array $metadata = null,
    ) {}

    /**
     * Convert to array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'method' => $this->method->value,
            'recipient_phone' => $this->recipientPhone,
            'recipient_name' => $this->recipientName,
            'recipient_email' => $this->recipientEmail,
            'period_start' => $this->periodStart?->format('Y-m-d H:i:s'),
            'period_end' => $this->periodEnd?->format('Y-m-d H:i:s'),
            'metadata' => $this->metadata,
        ];
    }
}
