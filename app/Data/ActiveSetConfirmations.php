<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use JsonSerializable;

readonly class ActiveSetConfirmations implements JsonSerializable
{
    private function __construct(
        private int $activeTotal,
        private int $unclaimed,
    ) {}

    /**
     * Count the actively forging delegates and how many of them are unclaimed.
     */
    public static function current(): self
    {
        return new self(
            activeTotal: Delegate::activeCount(),
            unclaimed: Delegate::query()->active()->whereNull('user_id')->count(),
        );
    }

    /**
     * @return array{activeTotal: int, majorityThreshold: int, unclaimed: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'activeTotal' => $this->activeTotal,
            'majorityThreshold' => $this->majorityThreshold(),
            'unclaimed' => $this->unclaimed,
        ];
    }

    /**
     * The number of confirmations needed for a majority of the active set.
     */
    private function majorityThreshold(): int
    {
        return $this->activeTotal === 0 ? 0 : intdiv($this->activeTotal, 2) + 1;
    }
}
