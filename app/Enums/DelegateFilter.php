<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ParsesQueryValues;

enum DelegateFilter: string
{
    use ParsesQueryValues;

    case Claimed = 'claimed';
    case Unclaimed = 'unclaimed';
    case Confirmed = 'confirmed';
    case NotConfirmed = 'not_confirmed';
    case Active = 'active';
    case Standby = 'standby';
    case Resigned = 'resigned';

    /**
     * Filters within the same group widen the results, while filters across
     * groups narrow them down.
     */
    public function group(): DelegateFilterGroup
    {
        return match ($this) {
            self::Claimed, self::Unclaimed => DelegateFilterGroup::Claim,
            self::Confirmed, self::NotConfirmed => DelegateFilterGroup::Confirmation,
            self::Active, self::Standby, self::Resigned => DelegateFilterGroup::Status,
        };
    }
}
