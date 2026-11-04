<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DelegateFilter;
use App\Enums\DelegateStatus;
use App\Models\Concerns\SearchesColumns;
use Carbon\CarbonInterface;
use Database\Factories\DelegateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $username
 * @property string $address
 * @property string $public_key
 * @property int|null $rank
 * @property bool $is_resigned
 * @property string|null $observed_ip
 * @property string|null $observed_version
 * @property CarbonInterface|null $last_notified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'address', 'public_key', 'rank', 'is_resigned'])]
class Delegate extends Model
{
    /** @use HasFactory<DelegateFactory> */
    use HasFactory;

    use SearchesColumns;

    public const string ACTIVE_COUNT_CACHE_KEY = 'delegates.active_count';

    /**
     * The number of top ranked delegates that are actively forging on the network.
     */
    public static function activeCount(): int
    {
        return (int) Cache::memo()->get(self::ACTIVE_COUNT_CACHE_KEY, 0);
    }

    /**
     * The accounts that claimed the delegate.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * The account that claimed the delegate first, the one admins contact.
     */
    public function firstClaimer(): ?User
    {
        return $this->users->sortBy('pivot.created_at')->first();
    }

    /**
     * @return list<literal-string>
     */
    protected function searchableColumns(): array
    {
        return ['username', 'address', 'public_key'];
    }

    /**
     * Match delegates that are actively forging: ranked within the active set
     * and not resigned.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_resigned', false)
            ->whereNotNull('rank')
            ->where('rank', '<=', self::activeCount());
    }

    /**
     * Match delegates waiting outside the active set: unranked or ranked
     * below it, and not resigned.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function standby(Builder $query): void
    {
        $query->where('is_resigned', false)
            ->where(fn (Builder $query) => $query
                ->whereNull('rank')
                ->orWhere('rank', '>', self::activeCount()));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, DelegateStatus $status): void
    {
        match ($status) {
            DelegateStatus::Active => $query->active(),
            DelegateStatus::Standby => $query->standby(),
            DelegateStatus::Resigned => $query->where('is_resigned', true),
        };
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function claimed(Builder $query): void
    {
        $query->has('users');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unclaimed(Builder $query): void
    {
        $query->doesntHave('users');
    }

    /**
     * Match claimed delegates that have not confirmed upgrading to the latest
     * published release. With nothing published, there is nothing to confirm.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notConfirmed(Builder $query): void
    {
        $release = Release::latestPublished();

        if ($release === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->claimed()->notUpgradedTo($release);
    }

    /**
     * Match delegates meeting any of the given filters, or every delegate when
     * no filters are given.
     *
     * @param  Builder<self>  $query
     * @param  list<DelegateFilter>  $filters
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
                    DelegateFilter::Standby => $query->standby(),
                    DelegateFilter::NotConfirmed => $query->notConfirmed(),
                    DelegateFilter::Unclaimed => $query->unclaimed(),
                });
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'is_resigned' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ReleaseNotification, $this>
     */
    public function releaseNotifications(): HasMany
    {
        return $this->hasMany(ReleaseNotification::class);
    }

    /**
     * @return HasMany<ReleaseNotification, $this>
     */
    public function releaseNotificationsToCurrentOwners(): HasMany
    {
        return $this->releaseNotifications()->toCurrentOwner();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withNotificationSummary(Builder $query): void
    {
        $latestRelease = Release::latestPublished();

        $query
            ->withExists(['releaseNotificationsToCurrentOwners as is_notified' => fn (Builder $notifications) => self::sinceLatestPublished($notifications, $latestRelease)])
            ->withMax('releaseNotificationsToCurrentOwners as last_notified_at', 'created_at')
            ->withCasts(['last_notified_at' => 'datetime']);
    }

    /**
     * @param  Builder<ReleaseNotification>  $notifications
     */
    private static function sinceLatestPublished(Builder $notifications, ?Release $latestRelease): void
    {
        if ($latestRelease === null) {
            $notifications->whereKey([]);

            return;
        }

        $notifications->sincePublished($latestRelease);
    }

    /**
     * @return HasMany<DelegateUpgrade, $this>
     */
    public function upgrades(): HasMany
    {
        return $this->hasMany(DelegateUpgrade::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upgradedTo(Builder $query, Release $release): void
    {
        $query->whereHas('upgrades', fn (Builder $query) => $query->whereBelongsTo($release));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notUpgradedTo(Builder $query, Release $release): void
    {
        $query->whereDoesntHave('upgrades', fn (Builder $query) => $query->whereBelongsTo($release));
    }

    /**
     * Add the `confirmed_version` of the newest published release the
     * delegate confirmed upgrading to, or null when it confirmed none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withConfirmedVersion(Builder $query): void
    {
        $query->addSelect(['confirmed_version' => Release::query()
            ->select('releases.version')
            ->join('delegate_upgrades', 'delegate_upgrades.release_id', '=', 'releases.id')
            ->whereColumn('delegate_upgrades.delegate_id', 'delegates.id')
            ->whereNotNull('releases.published_at')
            ->latest('releases.published_at')
            ->limit(1),
        ]);
    }

    /**
     * Match delegates observed on-chain running the version.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function observedOn(Builder $query, string $version): void
    {
        $query->where('observed_version', $version);
    }

    /**
     * Match delegates observed on-chain running any version other than the given one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function observedNotOn(Builder $query, string $version): void
    {
        $query->whereNotNull('observed_version')->where('observed_version', '!=', $version);
    }

    /**
     * Match delegates whose version could not be observed on-chain.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function versionUnobserved(Builder $query): void
    {
        $query->whereNull('observed_version');
    }

    public function isClaimed(): bool
    {
        if ($this->relationLoaded('users')) {
            return $this->users->isNotEmpty();
        }

        $usersExist = $this->getAttribute('users_exists');

        return is_bool($usersExist) ? $usersExist : $this->users()->exists();
    }

    /**
     * Whether a current owner of the delegate has been emailed about the latest
     * published release.
     */
    public function isNotified(): bool
    {
        $isNotified = $this->getAttribute('is_notified');

        if (is_bool($isNotified)) {
            return $isNotified;
        }

        $latestRelease = Release::latestPublished();

        return $latestRelease !== null && $this->releaseNotificationsToCurrentOwners()->sincePublished($latestRelease)->exists();
    }

    public function lastNotifiedAt(): ?CarbonInterface
    {
        if (array_key_exists('last_notified_at', $this->getAttributes())) {
            return $this->last_notified_at;
        }

        return $this->releaseNotificationsToCurrentOwners()->latest()->first()?->created_at;
    }

    /**
     * Whether the delegate is forging, waiting outside the active set, or resigned.
     */
    public function status(): DelegateStatus
    {
        return match (true) {
            $this->is_resigned => DelegateStatus::Resigned,
            $this->rank !== null && $this->rank <= self::activeCount() => DelegateStatus::Active,
            default => DelegateStatus::Standby,
        };
    }
}
