<?php

declare(strict_types=1);

namespace App\Enums;

enum DelegateStatus: string
{
    case Active = 'active';
    case Standby = 'standby';
    case Resigned = 'resigned';
}
