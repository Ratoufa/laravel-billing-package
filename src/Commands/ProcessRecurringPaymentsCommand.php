<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Ratoufa\Billing\BillingManager;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Models\Subscription;
use Throwable;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\warning;

final class ProcessRecurringPaymentsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'billing:process-payments
                            {--dry-run : Show what would be processed without making changes}';

    /**
     * @var string
     */
    protected $description = 'Process recurring payments for subscriptions that need renewal';

    public function __construct(
        private readonly BillingManager $billing,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            warning('DRY RUN - No changes will be made');
        }

        info('Processing recurring payments...');

        /** @var class-string<Subscription> $subscriptionModel */
        $subscriptionModel = config('billing.models.subscription', Subscription::class);

        $subscriptions = $subscriptionModel::query()
            ->needsRenewal()
            ->with(['billable', 'plan'])
            ->get();

        if ($subscriptions->isEmpty()) {
            note('No subscriptions need renewal.');

            return self::SUCCESS;
        }

        info(sprintf('Found %s subscription(s) to process.', $subscriptions->count()));

        $processed = 0;
        $failed = 0;

        $progress = progress(
            label: 'Processing subscriptions',
            steps: $subscriptions->count(),
        );

        $progress->start();

        foreach ($subscriptions as $subscription) {
            $this->processSubscription($subscription, $isDryRun, $processed, $failed);
            $progress->advance();
        }

        $progress->finish();

        info('');
        info(sprintf('Completed: %d processed, %d failed.', $processed, $failed));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function processSubscription(
        Subscription $subscription,
        bool $isDryRun,
        int &$processed,
        int &$failed
    ): void {
        $billable = $subscription->billable;
        $plan = $subscription->plan;

        if ($billable === null || $plan === null) {
            warning(sprintf('Skipping subscription %d: missing billable or plan', $subscription->id));
            $failed++;

            return;
        }

        $amount = $plan->price * $subscription->quantity;

        note(sprintf('Processing subscription %d for %d %s...', $subscription->id, $amount, $plan->currency));

        if ($isDryRun) {
            $processed++;

            return;
        }

        try {
            $paymentIntent = $this->billing->createPaymentIntent(
                $billable,
                $amount,
                [
                    'subscription_id' => $subscription->id,
                    'description' => 'Renewal for '.$plan->name,
                    'metadata' => [
                        'subscription_id' => $subscription->id,
                        'plan_id' => $plan->id,
                        'renewal' => true,
                    ],
                ]
            );

            info('  -> Payment intent created: '.$paymentIntent['transaction_id']);
            info('  -> Checkout URL: '.$paymentIntent['checkout_url']);

            // Update subscription metadata with pending payment
            $subscription->update([
                'metadata' => array_merge($subscription->metadata ?? [], [
                    'pending_renewal_intent' => $paymentIntent['transaction_id'],
                    'pending_renewal_url' => $paymentIntent['checkout_url'],
                ]),
            ]);

            $processed++;
        } catch (Throwable $throwable) {
            error('  -> Failed: '.$throwable->getMessage());

            Log::error('Failed to process recurring payment for subscription '.$subscription->id, [
                'exception' => $throwable,
            ]);

            // Mark as past due if payment fails
            $subscription->update(['status' => SubscriptionStatusEnum::PastDue->value]);

            $failed++;
        }
    }
}
