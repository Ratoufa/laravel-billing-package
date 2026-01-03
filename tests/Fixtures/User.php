<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\Concerns\Billable;

final class User extends Model
{
    use Billable;

    protected $guarded = [];
}
