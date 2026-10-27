<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\DelegateStatus;
use App\Models\Delegate;
use JsonSerializable;

readonly class DelegateStatusCounts implements JsonSerializable
{
    private function __construct(
        private int $all,
        private int $active,
        private int $standby,
        private int $resigned,
    ) {}

    /**
     * Count every registered delegate and the delegates in each status.
     */
    public static function current(): self
    {
        return new self(
            all: Delegate::query()->count(),
            active: Delegate::query()->withStatus(DelegateStatus::Active)->count(),
            standby: Delegate::query()->withStatus(DelegateStatus::Standby)->count(),
            resigned: Delegate::query()->withStatus(DelegateStatus::Resigned)->count(),
        );
    }

    /**
     * @return array{all: int, active: int, standby: int, resigned: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'all' => $this->all,
            'active' => $this->active,
            'standby' => $this->standby,
            'resigned' => $this->resigned,
        ];
    }
}
