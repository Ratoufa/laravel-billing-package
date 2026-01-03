<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

/**
 * Maps carrier names from libphonenumber to FedaPay payment mode codes.
 */
final class CarrierMapper
{
    /**
     * Mapping of carriers to FedaPay modes, organized by country code.
     *
     * @var array<string, array<string, string>>
     */
    private const array CARRIER_MAP = [
        // Benin
        'BJ' => [
            'mtn' => 'mtn_open',
            'moov' => 'moov',
            'celtiis' => 'sbin',
        ],
        // Togo
        'TG' => [
            'moov' => 'moov_tg',
            'togocel' => 'togocel',
            'mixx' => 'togocel', // Alias for "Mixx By Yas"
            'togo cellulaire' => 'togocel',
            'togo telecom' => 'togocel',
        ],
        // Côte d'Ivoire
        'CI' => [
            'mtn' => 'mtn_ci',
            'orange' => 'mtn_ci', // Some carriers might be detected as Orange
        ],
        // Niger
        'NE' => [
            'airtel' => 'airtel_ne',
        ],
        // Senegal
        'SN' => [
            'free' => 'free_sn',
        ],
        // Guinea
        'GN' => [
            'mtn' => 'mtn_open_gn',
        ],
    ];

    /**
     * Human-readable names for FedaPay modes.
     *
     * @var array<string, string>
     */
    private const array MODE_NAMES = [
        'mtn_open' => 'MTN Mobile Money (Benin)',
        'moov' => 'Moov Money (Benin)',
        'sbin' => 'Celtiis (Benin)',
        'moov_tg' => 'Moov Money (Togo)',
        'togocel' => 'TMoney / Mixx By Yas (Togo)',
        'mtn_ci' => 'MTN Mobile Money (Côte d\'Ivoire)',
        'airtel_ne' => 'Airtel Money (Niger)',
        'free_sn' => 'Free Money (Sénégal)',
        'mtn_open_gn' => 'MTN Mobile Money (Guinée)',
    ];

    /**
     * Get the FedaPay mode code from a carrier name and country code.
     */
    public function getFedaPayMode(string $carrierName, string $countryCode): ?string
    {
        $countryCode = mb_strtoupper($countryCode);
        $carrierNormalized = $this->normalizeCarrierName($carrierName);

        if (! isset(self::CARRIER_MAP[$countryCode])) {
            return null;
        }

        // Try exact match first
        if (isset(self::CARRIER_MAP[$countryCode][$carrierNormalized])) {
            return self::CARRIER_MAP[$countryCode][$carrierNormalized];
        }

        // Try partial match (carrier name contains one of our keys)
        foreach (self::CARRIER_MAP[$countryCode] as $key => $mode) {
            if (str_contains($carrierNormalized, $key)) {
                return $mode;
            }
        }

        return null;
    }

    /**
     * Get the human-readable name for a FedaPay mode.
     */
    public function getModeName(string $mode): ?string
    {
        return self::MODE_NAMES[$mode] ?? null;
    }

    /**
     * Check if a FedaPay mode is valid.
     */
    public function isValidMode(string $mode): bool
    {
        return isset(self::MODE_NAMES[$mode]);
    }

    /**
     * Get all supported countries.
     *
     * @return array<int, string>
     */
    public function getSupportedCountries(): array
    {
        return array_keys(self::CARRIER_MAP);
    }

    /**
     * Get all modes for a specific country.
     *
     * @return array<string, string>
     */
    public function getModesForCountry(string $countryCode): array
    {
        $countryCode = mb_strtoupper($countryCode);

        if (! isset(self::CARRIER_MAP[$countryCode])) {
            return [];
        }

        $modes = [];
        foreach (array_unique(array_values(self::CARRIER_MAP[$countryCode])) as $mode) {
            $modes[$mode] = self::MODE_NAMES[$mode] ?? $mode;
        }

        return $modes;
    }

    /**
     * Normalize carrier name for matching.
     */
    private function normalizeCarrierName(string $carrierName): string
    {
        return mb_strtolower(mb_trim($carrierName));
    }
}
