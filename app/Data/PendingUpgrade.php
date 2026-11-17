<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;

/**
 * The latest published release while some of the user's delegates have not
 * confirmed upgrading to it.
 */
readonly class PendingUpgrade implements JsonSerializable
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
            ->withExists(['upgrades as is_updated' => fn ($upgrades) => $upgrades->whereBelongsTo($release)])
            ->orderBy('is_updated')
            ->orderByRaw('rank is null')
            ->orderBy('rank')
            ->orderByName()
            ->get();

        $allConfirmed = $delegates->every(fn (Delegate $delegate): bool => (bool) $delegate->getAttribute('is_updated'));

        if ($allConfirmed && $delegates->count() <= 1) {
            return null;
        }

        return new self($release, $delegates);
    }

    /**
     * @return array{
     *     release: array{id: int, version: string, title: string, type: string, githubUrl: string, notesHtml: string, changelogHtml: string},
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
                'type' => $this->release->type->value,
                'githubUrl' => $this->release->github_url,
                'notesHtml' => $this->release->notesHtml(),
                'changelogHtml' => $this->release->changelogHtml(),
            ],
            'activation' => $this->activation()?->toArray(),
            'delegates' => array_values($this->delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'address' => $delegate->address,
                'rank' => $delegate->rank,
                'isUpdated' => (bool) $delegate->getAttribute('is_updated'),
            ])->all()),
        ];
    }

    /**
     * The release activates at its lowest milestone.
     */
    private function activation(): ?MilestoneActivation
    {
        /** @var int|null $height */
        $height = $this->release->milestones()->min('height');
        $blockRate = BlockRate::current();

        if ($height === null || $blockRate === null) {
            return null;
        }

        return MilestoneActivation::estimate((int) $height, $blockRate);
    }
}
