<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberUtil;

/**
 * Service for handling phone numbers using libphonenumber.
 */
final class PhoneNumberService
{
    /**
     * West African country codes supported by the billing package.
     *
     * @var array<int, string>
     */
    private const array SUPPORTED_COUNTRIES = ['BJ', 'BF', 'CI', 'ML', 'NE', 'SN', 'TG', 'GN'];

    /**
     * Default country code if none can be detected.
     */
    private string $defaultCountry = 'TG';

    public function __construct(
        private readonly PhoneNumberUtil $phoneUtil,
        private readonly PhoneNumberToCarrierMapper $carrierMapper,
    ) {}

    /**
     * Create a new instance with default dependencies.
     */
    public static function create(): self
    {
        return new self(
            PhoneNumberUtil::getInstance(),
            PhoneNumberToCarrierMapper::getInstance(),
        );
    }

    /**
     * Format a phone number for API requests.
     *
     * @return array{number: string, country: string}|null
     */
    public function format(?string $phone): ?array
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        $parsed = $this->parse($phone);
        if (! $parsed instanceof PhoneNumber) {
            return null;
        }

        $country = $this->phoneUtil->getRegionCodeForNumber($parsed);

        return [
            'number' => $this->phoneUtil->format($parsed, PhoneNumberFormat::E164),
            'country' => $country !== null ? mb_strtolower($country) : $this->defaultCountry,
        ];
    }

    /**
     * Parse a phone number string into a PhoneNumber object.
     */
    public function parse(string $phone): ?PhoneNumber
    {
        try {
            return $this->phoneUtil->parse($phone, $this->defaultCountry);
        } catch (NumberParseException) {
            return null;
        }
    }

    /**
     * Normalize a phone number by removing non-numeric characters.
     */
    public function normalize(string $phone): string
    {
        $normalized = preg_replace('/[^0-9+]/', '', $phone);

        return $normalized ?? '';
    }

    /**
     * Detect the country from a phone number.
     */
    public function detectCountry(string $phone): string
    {
        $parsed = $this->parse($phone);

        if (! $parsed instanceof PhoneNumber) {
            return mb_strtolower($this->defaultCountry);
        }

        $regionCode = $this->phoneUtil->getRegionCodeForNumber($parsed);

        return $regionCode !== null ? mb_strtolower($regionCode) : mb_strtolower($this->defaultCountry);
    }

    /**
     * Detect the carrier name from a phone number.
     */
    public function detectCarrier(string $phone): ?string
    {
        $parsed = $this->parse($phone);

        if (! $parsed instanceof PhoneNumber) {
            return null;
        }

        $carrier = $this->carrierMapper->getNameForNumber($parsed, 'en');

        return $carrier !== '' ? $carrier : null;
    }

    /**
     * Ensure the phone number has a + prefix (E.164 format).
     */
    public function ensurePrefix(string $phone): string
    {
        $parsed = $this->parse($phone);

        if ($parsed instanceof PhoneNumber) {
            return $this->phoneUtil->format($parsed, PhoneNumberFormat::E164);
        }

        // Fallback to simple normalization
        $normalized = $this->normalize($phone);

        if (! str_starts_with($normalized, '+')) {
            return '+'.$normalized;
        }

        return $normalized;
    }

    /**
     * Check if a phone number is valid.
     */
    public function isValid(string $phone): bool
    {
        $parsed = $this->parse($phone);

        if (! $parsed instanceof PhoneNumber) {
            return false;
        }

        return $this->phoneUtil->isValidNumber($parsed);
    }

    /**
     * Check if a phone number is valid for a West African country.
     */
    public function isValidWestAfrican(string $phone): bool
    {
        $parsed = $this->parse($phone);

        if (! $parsed instanceof PhoneNumber) {
            return false;
        }

        $regionCode = $this->phoneUtil->getRegionCodeForNumber($parsed);

        if ($regionCode === null) {
            return false;
        }

        return in_array(mb_strtoupper($regionCode), self::SUPPORTED_COUNTRIES, true)
            && $this->phoneUtil->isValidNumber($parsed);
    }

    /**
     * Set the default country code.
     */
    public function setDefaultCountry(string $country): self
    {
        $this->defaultCountry = mb_strtoupper($country);

        return $this;
    }

    /**
     * Get all supported countries.
     *
     * @return array<int, string>
     */
    public function getSupportedCountries(): array
    {
        return self::SUPPORTED_COUNTRIES;
    }
}
