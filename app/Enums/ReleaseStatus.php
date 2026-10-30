<?php

declare(strict_types=1);

namespace App\Enums;

enum ReleaseStatus: string
{
    case Published = 'published';
    case Draft = 'draft';
}
