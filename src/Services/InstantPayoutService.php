<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Contracts\CommissionableContract;
use Ratoufa\Billing\Contracts\PayoutProvider;
use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Enums\PayoutMethodEnum;
use Ratoufa\Billing\Events\PayoutCompleted;
use Ratoufa\Billing\Events\PayoutFailed;
use Ratoufa\Billing\Exceptions\PayoutFailedException;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;
use Throwable;

final readonly class InstantPayoutService
{
    public function __construct(
        private BillingManager $billing,
        private CommissionCalculator $calculator,
    ) {}

    /**
     * Process an instant payout for a completed transaction.
     */
    public function processInstantPayout(Transaction $transaction): ?Payout
    {
        // Only process completed transactions
        if (! $transaction->isCompleted()) {
            return null;
        }

        // Skip if already assigned to a payout
        if ($transaction->payout_id !== null) {
            return null;
        }

        // Check if instant payouts are enabled
        /** @var string $payoutMode */
        $payoutMode = config('billing.marketplace.payout.mode', 'instant');

        if ($payoutMode !== 'instant') {
            return null;
        }

        // Get the organization
        /** @var (Model&CommissionableContract)|null $organization */
        $organization = $transaction->organization;

        if ($organization === null) {
            return null;
        }

        // Check minimum amount
        if (! $this->calculator->meetsMinimumPayout($transaction->net_amount)) {
            return null;
        }

        return $this->executeInstantPayout($organization, $transaction);
    }

    /**
     * Retry a failed instant payout.
     */
    public function retryPayout(Payout $payout): Payout
    {
        if (! $payout->isFailed()) {
            throw new PayoutFailedException('Can only retry failed payouts');
        }

        /** @var (Model&CommissionableContract)|null $organization */
        $organization = $payout->organization;

        if ($organization === null) {
            throw new PayoutFailedException('Organization not found');
        }

        $payoutData = new PayoutData(
            amount: $payout->amount,
            currency: $payout->currency,
            method: $payout->getMethodEnum(),
            recipientPhone: $payout->recipient_phone,
            recipientName: $payout->recipient_name,
            periodStart: $payout->period_start ? new DateTimeImmutable($payout->period_start->toDateTimeString()) : null,
            periodEnd: $payout->period_end ? new DateTimeImmutable($payout->period_end->toDateTimeString()) : null,
            metadata: $payout->metadata,
        );

        // Reset payout status
        $payout->update([
            'status' => 'pending',
            'failed_reason' => null,
        ]);

        $provider = $this->billing->provider($payout->provider);

        if (! $provider instanceof PayoutProvider) {
            return $payout;
        }

        try {
            $result = $provider->createPayout($payoutData);

            if (isset($result['payout_id'])) {
                $payout->markAsProcessing($result['payout_id']);
            }

            if (isset($result['status']) && $result['status'] === 'completed') {
                $payout->markAsCompleted();
                event(new PayoutCompleted($payout));
            }
        } catch (Throwable $throwable) {
            $payout->markAsFailed($throwable->getMessage());
            event(new PayoutFailed($payout, $throwable->getMessage()));

            throw new PayoutFailedException(
                message: 'Payout retry failed: '.$throwable->getMessage(),
                previous: $throwable,
            );
        }

        return $payout->fresh() ?? $payout;
    }

    /**
     * Execute the instant payout via the provider.
     *
     * @param  Model&CommissionableContract  $organization
     */
    private function executeInstantPayout($organization, Transaction $transaction): Payout
    {
        $payoutData = new PayoutData(
            amount: $transaction->net_amount,
            currency: $transaction->currency,
            method: PayoutMethodEnum::MobileMoney,
            recipientPhone: $organization->getPayoutPhone(),
            recipientName: $organization->getPayoutName(),
            periodStart: new DateTimeImmutable($transaction->paid_at?->toDateTimeString() ?? 'now'),
            periodEnd: new DateTimeImmutable($transaction->paid_at?->toDateTimeString() ?? 'now'),
            metadata: [
                'transaction_id' => $transaction->id,
                'instant_payout' => true,
            ],
        );

        // Create payout record
        $payout = $organization->createPayout($payoutData, [
            'provider' => $transaction->provider,
        ]);

        // Link the transaction
        $transaction->update(['payout_id' => $payout->id]);

        // Execute via provider if it supports payouts
        $provider = $this->billing->provider($transaction->provider);

        if (! $provider instanceof PayoutProvider) {
            // Provider doesn't support payouts, leave as pending
            return $payout;
        }

        try {
            $result = $provider->createPayout($payoutData);

            if (isset($result['payout_id'])) {
                $payout->markAsProcessing($result['payout_id']);
            }

            // If the provider returns immediate success
            if (isset($result['status']) && $result['status'] === 'completed') {
                $payout->markAsCompleted();
                event(new PayoutCompleted($payout));
            }
        } catch (Throwable $throwable) {
            $payout->markAsFailed($throwable->getMessage());

            // Unlink transaction so it can be retried
            $transaction->update(['payout_id' => null]);

            event(new PayoutFailed($payout, $throwable->getMessage()));

            throw new PayoutFailedException(
                message: 'Instant payout failed: '.$throwable->getMessage(),
                previous: $throwable,
            );
        }

        return $payout;
    }
}
