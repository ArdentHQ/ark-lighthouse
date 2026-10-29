<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use JsonSerializable;

readonly class ActiveSetConfirmations implements JsonSerializable
{
    private function __construct(
        private int $activeTotal,
        private int $confirmed,
        private int $unclaimed,
    ) {}

    /**
     * Count the actively forging delegates against their upgrade confirmations for the release.
     */
    public static function current(Release $release): self
    {
        return new self(
            activeTotal: Delegate::activeCount(),
            confirmed: Delegate::query()->active()->upgradedTo($release)->count(),
            unclaimed: Delegate::query()->active()->unclaimed()->count(),
        );
    }

    /**
     * @return array{
     *     activeTotal: int,
     *     confirmed: int,
     *     majorityThreshold: int,
     *     aboveMajority: int,
     *     notConfirmed: int,
     *     unclaimed: int,
     * }
     */
    public function jsonSerialize(): array
    {
        $majorityThreshold = self::majorityThreshold($this->activeTotal);

        return [
            'activeTotal' => $this->activeTotal,
            'confirmed' => $this->confirmed,
            'majorityThreshold' => $majorityThreshold,
            'aboveMajority' => max(0, $this->confirmed - $majorityThreshold),
            'notConfirmed' => max(0, $this->activeTotal - $this->confirmed),
            'unclaimed' => $this->unclaimed,
        ];
    }

    /**
     * The number of confirmations needed for a majority of the active set.
     */
    public static function majorityThreshold(int $activeTotal): int
    {
        return $activeTotal === 0 ? 0 : intdiv($activeTotal, 2) + 1;
    }
}
