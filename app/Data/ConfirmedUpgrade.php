<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;

/**
 * The latest published release with the user's delegates that confirmed
 * upgrading to it, so those confirmations can be removed.
 */
readonly class ConfirmedUpgrade implements JsonSerializable
{
    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private function __construct(
        private Release $release,
        private Collection $delegates,
    ) {}

    public static function forUser(User $user): ?self
    {
        $release = Release::latestPublished();

        if ($release === null) {
            return null;
        }

        $delegates = $user->delegates()
            ->whereHas('upgrades', fn (Builder $upgrades): Builder => $upgrades->whereBelongsTo($release))
            ->orderByRaw('rank is null')
            ->orderBy('rank')
            ->orderByName()
            ->get();

        if ($delegates->isEmpty()) {
            return null;
        }

        return new self($release, $delegates);
    }

    /**
     * @return array{
     *     release: array{id: int, version: string, title: string|null, githubUrl: string|null},
     *     activation: array{height: int, activatesAt: string}|null,
     *     delegates: list<array{username: string|null, address: string, rank: int|null, isUpdated: bool}>,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'release' => [
                'id' => $this->release->id,
                'version' => $this->release->version,
                'title' => $this->release->title,
                'githubUrl' => $this->release->github_url,
            ],
            'activation' => MilestoneActivation::forRelease($this->release)?->toArray(),
            'delegates' => array_values($this->delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'address' => $delegate->address,
                'rank' => $delegate->rank,
                'isUpdated' => true,
            ])->all()),
        ];
    }
}
