<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers\FedaPay;

use Ratoufa\Billing\Services\PhoneNumberService;

/**
 * Formats phone numbers for FedaPay API.
 *
 * Wrapper around PhoneNumberService for FedaPay-specific formatting.
 */
final readonly class PhoneNumberFormatter
{
    public function __construct(
        private PhoneNumberService $phoneService,
    ) {}

    /**
     * Create a new instance with default dependencies.
     */
    public static function create(): self
    {
        return new self(PhoneNumberService::create());
    }

    /**
     * Format a phone number for FedaPay API.
     *
     * @return array{number: string, country: string}|null
     */
    public function format(?string $phone): ?array
    {
        return $this->phoneService->format($phone);
    }

    /**
     * Normalize a phone number.
     */
    public function normalize(string $phone): string
    {
        return $this->phoneService->normalize($phone);
    }

    /**
     * Detect country from phone number.
     */
    public function detectCountry(string $phone, string $default = 'tg'): string
    {
        $this->phoneService->setDefaultCountry($default);

        return $this->phoneService->detectCountry($phone);
    }

    /**
     * Ensure phone number has + prefix.
     */
    public function ensurePrefix(string $phone): string
    {
        return $this->phoneService->ensurePrefix($phone);
    }
}
