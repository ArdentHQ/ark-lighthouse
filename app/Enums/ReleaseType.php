<?php

declare(strict_types=1);

namespace App\Enums;

enum ReleaseType: string
{
    case Regular = 'regular';
    case NetworkUpgrade = 'network_upgrade';
}
