<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use JsonSerializable;

readonly class ActiveSetConfirmations implements JsonSerializable
{
    private function __construct(
        private int $activeTotal,
        private int $confirmed,
        private int $unclaimed,
    ) {}

    /**
     * Count the actively forging delegates against the confirmations of the latest release.
     *
     * Confirmations and claims are not stored yet, so nothing has confirmed and
     * every active delegate counts as unclaimed.
     */
    public static function current(): self
    {
        $activeTotal = Delegate::activeCount();

        return new self(
            activeTotal: $activeTotal,
            confirmed: 0,
            unclaimed: $activeTotal,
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
        $majorityThreshold = $this->majorityThreshold();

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
    private function majorityThreshold(): int
    {
        return $this->activeTotal === 0 ? 0 : intdiv($this->activeTotal, 2) + 1;
    }
}
