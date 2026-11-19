<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;

readonly class ReleaseUpdateStatus implements JsonSerializable
{
    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private function __construct(
        private Release $release,
        private Collection $delegates,
    ) {}

    public static function forUser(User $user, Release $release): self
    {
        $delegates = $user->delegates()
            ->withExists(['upgrades as is_updated' => fn (Builder $upgrades): Builder => $upgrades->whereBelongsTo($release)])
            ->orderByRaw('rank is null')
            ->orderBy('rank')
            ->orderByName()
            ->get();

        return new self($release, $delegates);
    }

    /**
     * @return array{
     *     activation: array{height: int, activatesAt: string}|null,
     *     delegates: list<array{username: string|null, address: string, rank: int|null, isUpdated: bool}>,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'activation' => MilestoneActivation::forRelease($this->release)?->toArray(),
            'delegates' => array_values($this->delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'address' => $delegate->address,
                'rank' => $delegate->rank,
                'isUpdated' => (bool) $delegate->getAttribute('is_updated'),
            ])->all()),
        ];
    }
}
