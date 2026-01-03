<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

/**
 * Service for handling West African phone numbers.
 */
final class PhoneNumberService
{
    /**
     * Country code mappings for West African countries.
     *
     * @var array<int|string, string>
     */
    private const array COUNTRY_CODES = [
        229 => 'bj', // Benin
        226 => 'bf', // Burkina Faso
        225 => 'ci', // Côte d'Ivoire
        223 => 'ml', // Mali
        227 => 'ne', // Niger
        221 => 'sn', // Senegal
        228 => 'tg', // Togo
        224 => 'gn', // Guinea
    ];

    /**
     * Default country code if none can be detected.
     */
    private string $defaultCountry = 'tg';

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

        $phone = $this->normalize($phone);
        $country = $this->detectCountry($phone);

        return [
            'number' => $this->ensurePrefix($phone),
            'country' => $country,
        ];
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
        $phone = $this->normalize($phone);
        $phone = mb_ltrim($phone, '+');

        foreach (self::COUNTRY_CODES as $code => $country) {
            if (str_starts_with($phone, (string) $code)) {
                return $country;
            }
        }

        return $this->defaultCountry;
    }

    /**
     * Ensure the phone number has a + prefix.
     */
    public function ensurePrefix(string $phone): string
    {
        $phone = $this->normalize($phone);

        if (! str_starts_with($phone, '+')) {
            return '+'.$phone;
        }

        return $phone;
    }

    /**
     * Check if a phone number is valid for a West African country.
     */
    public function isValidWestAfrican(string $phone): bool
    {
        $phone = $this->normalize($phone);
        $phone = mb_ltrim($phone, '+');

        return array_any(array_keys(self::COUNTRY_CODES), fn ($code): bool => str_starts_with($phone, (string) $code));
    }

    /**
     * Set the default country code.
     */
    public function setDefaultCountry(string $country): self
    {
        $this->defaultCountry = $country;

        return $this;
    }

    /**
     * Get all supported country codes.
     *
     * @return array<int|string, string>
     */
    public function getSupportedCountries(): array
    {
        return self::COUNTRY_CODES;
    }
}
