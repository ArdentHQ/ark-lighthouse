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
     * Release confirmations are not stored yet, so nothing has confirmed.
     */
    public static function current(): self
    {
        return new self(
            activeTotal: Delegate::activeCount(),
            confirmed: 0,
            unclaimed: Delegate::query()->active()->whereNull('user_id')->count(),
        );
    }

    /**
     * The sample numbers from the design, for comparing the page with Figma.
     */
    public static function figmaSampleStats(): self
    {
        return new self(activeTotal: 51, confirmed: 41, unclaimed: 6);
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
