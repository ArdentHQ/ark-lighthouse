<?php

declare(strict_types=1);

namespace App\Enums;

enum UserPermission: string
{
    case AccessAdmin = 'admin:access';

    /**
     * The camelCase flag key used when exposing this permission to the frontend.
     */
    public function flag(): string
    {
        return 'can'.$this->name;
    }
}
