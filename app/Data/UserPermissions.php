<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use Illuminate\Support\Collection;
use JsonSerializable;

readonly class UserPermissions implements JsonSerializable
{
    /**
     * @param  array<string, bool>  $flags
     */
    private function __construct(private array $flags) {}

    /**
     * Build the permission flags for the given role. A null role (guest)
     * yields every flag as false.
     */
    public static function forRole(?UserRole $role): self
    {
        $flags = new Collection(UserPermission::cases())
            ->mapWithKeys(fn (UserPermission $permission): array => [
                $permission->flag() => $role?->hasPermission($permission) ?? false,
            ])
            ->all();

        return new self($flags);
    }

    /**
     * @return array<string, bool>
     */
    public function jsonSerialize(): array
    {
        return $this->flags;
    }
}
