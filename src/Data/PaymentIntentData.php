<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Data;

final readonly class PaymentIntentData
{
    public function __construct(
        public string $transactionId,
        public string $token,
        public string $checkoutUrl,
        public string $status,
        public ?int $paymentId = null,
        public ?string $mode = null,
        public ?string $modeName = null,
        public ?string $message = null,
    ) {}

    /**
     * Create from an array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            transactionId: (string) ($data['transaction_id'] ?? ''),
            token: (string) ($data['token'] ?? ''),
            checkoutUrl: (string) ($data['checkout_url'] ?? ''),
            status: (string) ($data['status'] ?? 'pending'),
            paymentId: isset($data['payment_id']) ? (int) $data['payment_id'] : null,
            mode: $data['mode'] ?? null,
            modeName: $data['mode_name'] ?? null,
            message: $data['message'] ?? null,
        );
    }

    /**
     * Convert to array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'transaction_id' => $this->transactionId,
            'token' => $this->token,
            'checkout_url' => $this->checkoutUrl,
            'status' => $this->status,
            'payment_id' => $this->paymentId,
            'mode' => $this->mode,
            'mode_name' => $this->modeName,
            'message' => $this->message,
        ];
    }
}
