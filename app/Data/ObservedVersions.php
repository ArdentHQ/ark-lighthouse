<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Database\Eloquent\Builder;
use JsonSerializable;

readonly class ObservedVersions implements JsonSerializable
{
    private function __construct(
        private ?string $version,
        private int $observed,
        private int $confirmedNotObserved,
        private int $observedNotConfirmed,
        private int $versionUnavailable,
    ) {}

    /**
     * Compare the versions observed on-chain for the active delegates with the
     * release and with their upgrade confirmations for it.
     */
    public static function current(Release $release): self
    {
        $version = $release->version;

        return new self(
            version: $version,
            observed: Delegate::query()->active()->where('observed_version', $version)->count(),
            confirmedNotObserved: Delegate::query()
                ->active()
                ->upgradedTo($release)
                ->where(fn (Builder $query) => $query->whereNull('observed_version')->orWhere('observed_version', '!=', $version))
                ->count(),
            observedNotConfirmed: Delegate::query()->active()->notUpgradedTo($release)->where('observed_version', $version)->count(),
            versionUnavailable: Delegate::query()->active()->whereNull('observed_version')->count(),
        );
    }

    /**
     * @return array{
     *     version: string|null,
     *     observed: int,
     *     confirmedNotObserved: int,
     *     observedNotConfirmed: int,
     *     versionUnavailable: int,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'version' => $this->version,
            'observed' => $this->observed,
            'confirmedNotObserved' => $this->confirmedNotObserved,
            'observedNotConfirmed' => $this->observedNotConfirmed,
            'versionUnavailable' => $this->versionUnavailable,
        ];
    }
}
