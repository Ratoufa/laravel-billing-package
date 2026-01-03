<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Ratoufa\Billing\Models\Payout;

final readonly class PayoutFailed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Payout $payout,
        public string $reason,
    ) {}
}
