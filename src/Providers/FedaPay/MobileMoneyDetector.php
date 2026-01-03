<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers\FedaPay;

/**
 * Detects mobile money provider from phone number.
 */
final class MobileMoneyDetector
{
    /**
     * Mobile money modes supported for USSD Push payments.
     *
     * @var array<string, array{country: string, name: string, prefixes: array<int, string>}>
     */
    public const array MODES = [
        // Benin
        'mtn_open' => ['country' => 'bj', 'name' => 'MTN Mobile Money', 'prefixes' => ['229']],
        'moov' => ['country' => 'bj', 'name' => 'Moov Money', 'prefixes' => ['229']],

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

    /**
     * Detect the mobile money mode from a phone number.
     */
    public function detect(string $phoneNumber): ?string
    {
        $phone = $this->normalizePhone($phoneNumber);

        // Check against known prefixes
        foreach (self::MODES as $mode => $config) {
            foreach ($config['prefixes'] as $prefix) {
                if (str_starts_with($phone, $prefix)) {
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
        $modes = [];

        foreach (self::MODES as $mode => $config) {
            if ($country === null || $config['country'] === mb_strtolower($country)) {
                $modes[$mode] = $config['name'];
            }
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
        return self::MODES[$mode]['name'] ?? null;
    }

    /**
     * Validate if a mode is supported.
     */
    public function isValidMode(string $mode): bool
    {
        return isset(self::MODES[$mode]);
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
