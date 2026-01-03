<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers\FedaPay;

/**
 * Formats phone numbers for FedaPay API.
 */
final class PhoneNumberFormatter
{
    /**
     * Country code mappings.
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
     * Format a phone number for FedaPay API.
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
     * Normalize a phone number.
     */
    public function normalize(string $phone): string
    {
        $normalized = preg_replace('/[^0-9+]/', '', $phone);

        return $normalized ?? '';
    }

    /**
     * Detect country from phone number.
     */
    public function detectCountry(string $phone, string $default = 'tg'): string
    {
        $phone = $this->normalize($phone);
        $phone = mb_ltrim($phone, '+');

        foreach (self::COUNTRY_CODES as $code => $country) {
            if (str_starts_with($phone, (string) $code)) {
                return $country;
            }
        }

        return $default;
    }

    /**
     * Ensure phone number has + prefix.
     */
    public function ensurePrefix(string $phone): string
    {
        $phone = $this->normalize($phone);

        if (! str_starts_with($phone, '+')) {
            return '+'.$phone;
        }

        return $phone;
    }
}
