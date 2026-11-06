<?php

declare(strict_types=1);

namespace App\Enums;

enum DelegateFilterGroup
{
    case Claim;
    case Confirmation;
    case Status;
}
