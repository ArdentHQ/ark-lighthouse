<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use JsonSerializable;

readonly class DelegateStats implements JsonSerializable
{
    private function __construct(
        private int $total,
        private int $claimed,
        private int $pendingConfirmation,
    ) {}

    /**
     * Count the registered delegates by claim and confirmation state.
     * Release confirmations are not stored yet, so none are pending.
     */
    public static function current(): self
    {
        return new self(
            total: Delegate::query()->count(),
            claimed: Delegate::query()->whereNotNull('user_id')->count(),
            pendingConfirmation: 0,
        );
    }

    /**
     * @return array{total: int, claimed: int, pendingConfirmation: int, unclaimed: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'total' => $this->total,
            'claimed' => $this->claimed,
            'pendingConfirmation' => $this->pendingConfirmation,
            'unclaimed' => $this->total - $this->claimed,
        ];
    }
}
