<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Ratoufa\Billing\Services\CommissionService;
use Throwable;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\warning;

final class ProcessScheduledPayoutsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'billing:process-payouts
                            {--dry-run : Show what would be processed without making changes}';

    /**
     * @var string
     */
    protected $description = 'Process scheduled payouts for marketplace sellers';

    public function __construct(
        private readonly CommissionService $commissionService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            warning('DRY RUN - No changes will be made');
        }

        /** @var bool $marketplaceEnabled */
        $marketplaceEnabled = config('billing.marketplace.enabled', false);

        if (! $marketplaceEnabled) {
            warning('Marketplace module is not enabled.');
            note('Enable it by setting BILLING_MARKETPLACE_ENABLED=true');

            return self::SUCCESS;
        }

        info('Processing scheduled payouts...');

        if ($isDryRun) {
            $stats = $this->commissionService->getStatistics();

            note('Pending payouts: '.$stats['total_pending']);
            note(sprintf('Pending amount: %d XOF', $stats['pending_amount']));

            return self::SUCCESS;
        }

        try {
            $payouts = $this->commissionService->processBatchPayouts();

            if ($payouts->isEmpty()) {
                note('No payouts to process.');

                return self::SUCCESS;
            }

            $progress = progress(
                label: 'Sending payouts',
                steps: $payouts->count(),
            );

            $progress->start();

            $processed = 0;
            $failed = 0;

            foreach ($payouts as $payout) {
                try {
                    $this->commissionService->completePayout($payout);
                    $processed++;
                } catch (Throwable $e) {
                    $this->commissionService->failPayout($payout, $e->getMessage());
                    error(sprintf('Payout %d failed: %s', $payout->id, $e->getMessage()));
                    Log::error('Payout failed', ['payout_id' => $payout->id, 'exception' => $e]);
                    $failed++;
                }

                $progress->advance();
            }

            $progress->finish();

            info('');
            info(sprintf('Completed: %d processed, %d failed.', $processed, $failed));

            return $failed > 0 ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $throwable) {
            error('Error processing payouts: '.$throwable->getMessage());
            Log::error('Batch payout processing failed', ['exception' => $throwable]);

            return self::FAILURE;
        }
    }
}
