<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ParsesQueryValues;

enum ReleaseFilter: string
{
    use ParsesQueryValues;

    case NetworkUpgrade = 'network_upgrade';
    case Regular = 'regular';
    case AllConfirmed = 'all_confirmed';
}
