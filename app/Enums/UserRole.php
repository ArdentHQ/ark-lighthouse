<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case User = 'user';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Get all the permissions for this role.
     *
     * @return array<UserPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => UserPermission::cases(),
            self::User => [],
        };
    }

    /**
     * Determine if the role has the given permission.
     */
    public function hasPermission(UserPermission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
