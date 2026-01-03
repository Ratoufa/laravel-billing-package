<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Contracts;

use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Models\Payout;

interface PayoutProvider
{
    /**
     * Create a payout in the provider.
     *
     * @return array{payout_id: string, status: string}
     */
    public function createPayout(PayoutData $data): array;

    /**
     * Send/execute a payout.
     */
    public function sendPayout(Payout $payout): void;

    /**
     * Check the status of a payout.
     */
    public function checkPayoutStatus(string $providerPayoutId): string;

    /**
     * Determine if the provider supports payouts.
     */
    public function supportsPayouts(): bool;
}
