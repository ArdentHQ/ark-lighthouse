<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ParsesQueryValues;

enum DelegateFilter: string
{
    use ParsesQueryValues;

    case Standby = 'standby';
    case NotConfirmed = 'not_confirmed';
    case Unclaimed = 'unclaimed';
}
