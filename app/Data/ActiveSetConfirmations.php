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
     * Release confirmations are not stored yet, so the confirmed count comes
     * from config.
     */
    public static function current(): self
    {
        return new self(
            activeTotal: Delegate::activeCount(),
            confirmed: config()->integer('adoption.confirmed'),
            unclaimed: Delegate::query()->active()->whereNull('user_id')->count(),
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
