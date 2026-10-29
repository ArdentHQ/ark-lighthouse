<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReleaseFilter;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $version
 * @property string $title
 * @property string $github_url
 * @property ReleaseType $type
 * @property string $notes
 * @property string $changelog
 * @property bool $notify_delegates
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['version', 'title', 'github_url', 'type', 'notes', 'changelog', 'notify_delegates', 'published_at'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    /**
     * Milestones are linked by height so the link survives milestones being
     * removed and re-added by the milestone sync.
     *
     * @return BelongsToMany<Milestone, $this>
     */
    public function milestones(): BelongsToMany
    {
        return $this->belongsToMany(Milestone::class, 'milestone_release', 'release_id', 'milestone_height', 'id', 'height');
    }

    /**
     * The delegates' confirmations that they upgraded to this release.
     *
     * @return HasMany<DelegateUpgrade, $this>
     */
    public function upgrades(): HasMany
    {
        return $this->hasMany(DelegateUpgrade::class);
    }

    public function status(): ReleaseStatus
    {
        return $this->published_at === null ? ReleaseStatus::Draft : ReleaseStatus::Published;
    }

    /**
     * The most recently published release, the one delegates are asked to upgrade to.
     */
    public static function latestPublished(): ?self
    {
        return self::query()->published()->latest('published_at')->first();
    }

    /**
     * The version of the most recently published release, if any.
     */
    public static function latestPublishedVersion(): ?string
    {
        return self::query()->published()->latest('published_at')->value('version');
    }

    /**
     * Match releases that have been published. Unpublished releases are drafts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->whereNull('published_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, ReleaseStatus $status): void
    {
        match ($status) {
            ReleaseStatus::Published => $query->published(),
            ReleaseStatus::Draft => $query->draft(),
        };
    }

    /**
     * Match releases whose version or title contains the term, ignoring case.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach (['version', 'title'] as $column) {
                $query->orWhereRaw("lower({$column}) like ? escape ?", [$pattern, '\\']);
            }
        });
    }

    /**
     * Match published releases that every delegate in the active set has
     * confirmed. With no active set yet, no release counts as confirmed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function allConfirmed(Builder $query): void
    {
        if (Delegate::activeCount() === 0) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->published()->whereNotExists(
            Delegate::query()
                ->active()
                ->whereDoesntHave('upgrades', fn (Builder $upgrades) => $upgrades->whereColumn('delegate_upgrades.release_id', 'releases.id')),
        );
    }

    /**
     * Count the delegates in the active set that confirmed upgrading, as
     * `confirmed_count`.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withConfirmedCount(Builder $query): void
    {
        $query->withCount([
            'upgrades as confirmed_count' => fn (Builder $upgrades) => $upgrades->whereIn('delegate_id', Delegate::query()->active()->select('id')),
        ]);
    }

    /**
     * Match releases that satisfy any of the given quick filters.
     *
     * @param  Builder<self>  $query
     * @param  list<ReleaseFilter>  $filters
     */
    #[Scope]
    protected function filteredBy(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        $query->where(function (Builder $query) use ($filters): void {
            foreach ($filters as $filter) {
                $query->orWhere(fn (Builder $query) => match ($filter) {
                    ReleaseFilter::NetworkUpgrade => $query->where('type', ReleaseType::NetworkUpgrade),
                    ReleaseFilter::Regular => $query->where('type', ReleaseType::Regular),
                    ReleaseFilter::AllConfirmed => $query->allConfirmed(),
                });
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReleaseType::class,
            'notify_delegates' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
