<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Ratoufa\Billing\Models\Plan;
use Ratoufa\Billing\Models\Subscription;

final readonly class SubscriptionSwapped
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public Plan $oldPlan,
        public Plan $newPlan,
    ) {}
}
