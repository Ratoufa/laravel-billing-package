<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Services;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ratoufa\Billing\Contracts\CommissionableContract;
use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Enums\PayoutMethodEnum;
use Ratoufa\Billing\Enums\PayoutStatusEnum;
use Ratoufa\Billing\Enums\TransactionStatusEnum;
use Ratoufa\Billing\Events\PayoutCompleted;
use Ratoufa\Billing\Events\PayoutFailed;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;

final readonly class CommissionService
{
    public function __construct(
        private CommissionCalculator $calculator,
    ) {}

    /**
     * Process batch payouts for all organizations with pending amounts.
     *
     * @return Collection<int, Payout>
     */
    public function processBatchPayouts(): Collection
    {
        $payouts = collect();

        /** @var class-string<Model&CommissionableContract> $merchantModel */
        $merchantModel = config('billing.models.merchant', 'App\\Models\\Organization');

        /** @var class-string<Transaction> $transactionModel */
        $transactionModel = config('billing.models.transaction', Transaction::class);

        // Get all organizations with pending payouts
        $organizationIds = $transactionModel::query()
            ->where('status', TransactionStatusEnum::Completed->value)
            ->whereNull('payout_id')
            ->select('organization_id')
            ->distinct()
            ->pluck('organization_id');

        foreach ($organizationIds as $organizationId) {
            /** @var (Model&CommissionableContract)|null $organization */
            $organization = $merchantModel::find($organizationId);

            if ($organization === null) {
                continue;
            }

            /** @var Model&CommissionableContract $organization */
            $payout = $this->createPayoutForOrganization($organization);

            if ($payout instanceof Payout) {
                $payouts->push($payout);
            }
        }

        return $payouts;
    }

    /**
     * Create a payout for a specific organization.
     *
     * @param  Model&CommissionableContract  $organization
     */
    public function createPayoutForOrganization($organization): ?Payout
    {
        $pendingAmount = $organization->pendingPayoutAmount();

        if (! $this->calculator->meetsMinimumPayout($pendingAmount)) {
            return null;
        }

        $transactions = $organization->transactionsAwaitingPayout();

        if ($transactions->isEmpty()) {
            return null;
        }

        // Determine period
        $periodStart = $transactions->min('paid_at');
        $periodEnd = $transactions->max('paid_at');

        $firstTransaction = $transactions->first();
        $currency = $firstTransaction->currency;

        $payoutData = new PayoutData(
            amount: $pendingAmount,
            currency: $currency,
            method: PayoutMethodEnum::MobileMoney,
            recipientPhone: $organization->getPayoutPhone(),
            recipientName: $organization->getPayoutName(),
            periodStart: $periodStart ? new DateTimeImmutable($periodStart->toDateTimeString()) : null,
            periodEnd: $periodEnd ? new DateTimeImmutable($periodEnd->toDateTimeString()) : null,
        );

        return $organization->createPayout($payoutData);
    }

    /**
     * Mark a payout as completed.
     */
    public function completePayout(Payout $payout): Payout
    {
        DB::transaction(function () use ($payout): void {
            $payout->markAsCompleted();

            // Update all linked transactions
            Transaction::query()
                ->where('payout_id', $payout->id)
                ->update(['status' => TransactionStatusEnum::Completed->value]);
        });

        event(new PayoutCompleted($payout));

        return $payout->fresh() ?? $payout;
    }

    /**
     * Mark a payout as failed.
     */
    public function failPayout(Payout $payout, string $reason): Payout
    {
        DB::transaction(function () use ($payout, $reason): void {
            $payout->markAsFailed($reason);

            // Unlink transactions so they can be included in future payouts
            Transaction::query()
                ->where('payout_id', $payout->id)
                ->update(['payout_id' => null]);
        });

        event(new PayoutFailed($payout, $reason));

        return $payout->fresh() ?? $payout;
    }

    /**
     * Get pending payouts.
     *
     * @return Collection<int, Payout>
     */
    public function getPendingPayouts(): Collection
    {
        /** @var class-string<Payout> $payoutModel */
        $payoutModel = config('billing.models.payout', Payout::class);

        return $payoutModel::query()
            ->whereIn('status', [PayoutStatusEnum::Pending->value, PayoutStatusEnum::Processing->value])
            ->with('organization')
            ->get();
    }

    /**
     * Get payout statistics.
     *
     * @return array{total_pending: int, total_completed: int, total_failed: int, pending_amount: int, completed_amount: int}
     */
    public function getStatistics(): array
    {
        /** @var class-string<Payout> $payoutModel */
        $payoutModel = config('billing.models.payout', Payout::class);

        return [
            'total_pending' => $payoutModel::query()
                ->where('status', PayoutStatusEnum::Pending->value)
                ->count(),
            'total_completed' => $payoutModel::query()
                ->where('status', PayoutStatusEnum::Completed->value)
                ->count(),
            'total_failed' => $payoutModel::query()
                ->where('status', PayoutStatusEnum::Failed->value)
                ->count(),
            'pending_amount' => (int) $payoutModel::query()
                ->where('status', PayoutStatusEnum::Pending->value)
                ->sum('amount'),
            'completed_amount' => (int) $payoutModel::query()
                ->where('status', PayoutStatusEnum::Completed->value)
                ->sum('amount'),
        ];
    }
}
