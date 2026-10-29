<?php

declare(strict_types=1);

namespace App\Enums;

enum ReleaseType: string
{
    case Regular = 'regular';
    case NetworkUpgrade = 'network_upgrade';

    public function label(): string
    {
        return match ($this) {
            self::Regular => __('Regular release'),
            self::NetworkUpgrade => __('Network upgrade'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Regular => __('This release has no protocol activation requirement. Upgrade your nodes when convenient.'),
            self::NetworkUpgrade => __('This release changes protocol rules. Upgrade your nodes before activation to remain compatible with the network.'),
        };
    }
}
