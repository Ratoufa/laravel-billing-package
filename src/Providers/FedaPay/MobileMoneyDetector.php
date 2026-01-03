<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers\FedaPay;

use Ratoufa\Billing\Services\CarrierMapper;
use Ratoufa\Billing\Services\PhoneNumberService;

/**
 * Detects mobile money provider from phone number.
 *
 * Uses libphonenumber for carrier detection with fallback to prefix-based detection.
 */
final readonly class MobileMoneyDetector
{
    /**
     * Mobile money modes supported for USSD Push payments.
     * Used as fallback when libphonenumber cannot detect the carrier.
     *
     * @var array<string, array{country: string, name: string, prefixes: array<int, string>}>
     */
    public const array MODES = [
        // Benin
        'mtn_open' => ['country' => 'bj', 'name' => 'MTN Mobile Money', 'prefixes' => ['229']],
        'moov' => ['country' => 'bj', 'name' => 'Moov Money', 'prefixes' => ['229']],
        'sbin' => ['country' => 'bj', 'name' => 'Celtiis', 'prefixes' => ['229']],

        // Togo
        'moov_tg' => ['country' => 'tg', 'name' => 'Moov Money Togo', 'prefixes' => ['22896', '22897', '22898', '22899']],
        'togocel' => ['country' => 'tg', 'name' => 'TMoney (Togocel)', 'prefixes' => ['22890', '22891', '22892', '22893']],

        // Côte d'Ivoire
        'mtn_ci' => ['country' => 'ci', 'name' => 'MTN Côte d\'Ivoire', 'prefixes' => ['225']],

        // Niger
        'airtel_ne' => ['country' => 'ne', 'name' => 'Airtel Money Niger', 'prefixes' => ['227']],

        // Sénégal
        'free_sn' => ['country' => 'sn', 'name' => 'Free Money Sénégal', 'prefixes' => ['221']],

        // Guinée
        'mtn_open_gn' => ['country' => 'gn', 'name' => 'MTN Guinée', 'prefixes' => ['224']],
    ];

    public function __construct(
        private PhoneNumberService $phoneService,
        private CarrierMapper $carrierMapper,
    ) {}

    /**
     * Create a new instance with default dependencies.
     */
    public static function create(): self
    {
        return new self(
            PhoneNumberService::create(),
            new CarrierMapper(),
        );
    }

    /**
     * Detect the mobile money mode from a phone number.
     */
    public function detect(string $phoneNumber): ?string
    {
        // For Togo numbers, use prefix-based detection first (more accurate)
        $country = $this->phoneService->detectCountry($phoneNumber);
        if (mb_strtolower($country) === 'tg') {
            $mode = $this->detectWithPrefixes($phoneNumber);
            if ($mode !== null) {
                return $mode;
            }
        }

        // Try libphonenumber
        $mode = $this->detectWithLibphonenumber($phoneNumber);

        // Fallback to prefix-based detection for other countries
        if ($mode === null) {
            return $this->detectWithPrefixes($phoneNumber);
        }

        return $mode;
    }

    /**
     * Check if a phone number supports direct payment (USSD Push).
     */
    public function supportsDirectPayment(string $phoneNumber): bool
    {
        return $this->detect($phoneNumber) !== null;
    }

    /**
     * Get available modes for a country.
     *
     * @return array<string, string>
     */
    public function getAvailableModes(?string $country = null): array
    {
        if ($country !== null) {
            return $this->carrierMapper->getModesForCountry($country);
        }

        $modes = [];
        foreach (self::MODES as $mode => $config) {
            $modes[$mode] = $config['name'];
        }

        return $modes;
    }

    /**
     * Get modes available for Togo.
     *
     * @return array<string, string>
     */
    public function getTogoModes(): array
    {
        return $this->getAvailableModes('tg');
    }

    /**
     * Get the mode name for display.
     */
    public function getModeName(string $mode): ?string
    {
        return $this->carrierMapper->getModeName($mode) ?? self::MODES[$mode]['name'] ?? null;
    }

    /**
     * Validate if a mode is supported.
     */
    public function isValidMode(string $mode): bool
    {
        if ($this->carrierMapper->isValidMode($mode)) {
            return true;
        }

        return isset(self::MODES[$mode]);
    }

    /**
     * Detect using libphonenumber carrier detection.
     */
    private function detectWithLibphonenumber(string $phoneNumber): ?string
    {
        $carrier = $this->phoneService->detectCarrier($phoneNumber);

        if ($carrier === null) {
            return null;
        }

        $country = $this->phoneService->detectCountry($phoneNumber);

        return $this->carrierMapper->getFedaPayMode($carrier, $country);
    }

    /**
     * Detect using prefix-based matching (fallback).
     */
    private function detectWithPrefixes(string $phoneNumber): ?string
    {
        $phone = $this->normalizePhone($phoneNumber);

        // Check against known prefixes
        foreach (self::MODES as $mode => $config) {
            foreach ($config['prefixes'] as $prefix) {
                if (str_starts_with($phone, $prefix)) {
                    // For countries with multiple operators, use specific logic
                    if ($config['country'] === 'tg') {
                        return $this->detectTogoProvider($phone);
                    }

                    return $mode;
                }
            }
        }

        // Special detection for Togo (228)
        if (str_starts_with($phone, '228')) {
            return $this->detectTogoProvider($phone);
        }

        return null;
    }

    /**
     * Detect Togo-specific provider from phone number.
     */
    private function detectTogoProvider(string $phone): ?string
    {
        $localNumber = mb_substr($phone, 3);
        $firstTwo = mb_substr($localNumber, 0, 2);

        // Moov Togo: 96, 97, 98, 99
        if (in_array($firstTwo, ['96', '97', '98', '99'], true)) {
            return 'moov_tg';
        }

        // Togocel (TMoney): 90, 91, 92, 93
        if (in_array($firstTwo, ['90', '91', '92', '93'], true)) {
            return 'togocel';
        }

        return null;
    }

    /**
     * Normalize a phone number for detection.
     */
    private function normalizePhone(string $phone): string
    {
        $normalized = preg_replace('/[^0-9]/', '', $phone);

        return $normalized !== null ? mb_ltrim($normalized, '0') : '';
    }
}
