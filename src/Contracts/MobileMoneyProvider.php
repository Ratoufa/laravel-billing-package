<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\Data\PaymentIntentData;

interface MobileMoneyProvider extends BillingProvider
{
    /**
     * Charge without redirect (USSD Push).
     *
     * Sends a direct payment notification to the customer's phone.
     * The customer confirms by entering their PIN.
     *
     * @param  array<string, mixed>  $options
     */
    public function chargeWithoutRedirect(
        Model $billable,
        int $amount,
        string $phoneNumber,
        ?string $mode = null,
        array $options = []
    ): PaymentIntentData;

    /**
     * Detect the mobile money mode from a phone number.
     *
     * Returns the payment mode (e.g., 'moov_tg', 'togocel', 'mtn_open')
     * based on the phone number prefix.
     */
    public function detectMobileMoneyMode(string $phoneNumber): ?string;

    /**
     * Check if a phone number supports direct payment.
     */
    public function supportsDirectPayment(string $phoneNumber): bool;

    /**
     * Get available mobile money modes for a country.
     *
     * @return array<string, string> Array of mode => name pairs
     */
    public function getAvailableModes(?string $country = null): array;

    /**
     * Determine if the provider supports direct mobile money payments.
     */
    public function supportsDirectMobileMoney(): bool;
}
