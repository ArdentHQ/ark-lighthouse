<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DelegateFilter;
use App\Enums\DelegateStatus;
use App\Models\Concerns\SearchesColumns;
use Carbon\CarbonImmutable;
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
 * @property string|null $username
 * @property string $address
 * @property string $public_key
 * @property int|null $rank
 * @property bool $is_resigned
 * @property int $missed_blocks Blocks missed in a row since the delegate last forged.
 * @property int|null $missed_block_height Height of the latest of those missed blocks.
 * @property string|null $observed_ip
 * @property string|null $observed_version
 * @property CarbonInterface|null $observed_at When the delegate was last included in a version observation.
 * @property bool $is_notified Loaded by withNotificationSummary().
 * @property int $emails_sent Loaded by withNotificationSummary().
 * @property CarbonInterface|null $last_notified_at Loaded by withNotificationSummary().
 * @property bool $is_upgraded Loaded by withConfirmationSummary().
 * @property string|null $confirmed_version Loaded by withConfirmedVersion().
 * @property CarbonInterface|null $confirmed_at Loaded by withConfirmationSummary().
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
     * When the versions of the delegates were last observed on-chain.
     */
    public static function versionsObservedAt(): ?CarbonImmutable
    {
        $observedAt = self::query()->max('observed_at');

        return $observedAt === null ? null : CarbonImmutable::parse($observedAt);
    }

    /**
     * The delegate's username, or its address when it registered without one.
     */
    public function displayName(): string
    {
        return $this->username ?? $this->address;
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
     * Order delegates by username, with those registered without one last,
     * ordered by address.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderByName(Builder $query): void
    {
        $query->orderByRaw('username is null')
            ->orderBy('username')
            ->orderBy('address');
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
     * Match claimed delegates that confirmed upgrading to the latest published
     * release. With nothing published, there is nothing to confirm.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $release = Release::latestPublished();

        if ($release === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->claimed()->upgradedTo($release);
    }

    /**
     * Match active delegates whose owners still need to confirm upgrading to
     * the latest published release.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toNotify(Builder $query): void
    {
        $query->active()->notConfirmed();
    }

    /**
     * Match active delegates that have not confirmed the release and have an
     * owner who can receive its email.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function remindableAbout(Builder $query, Release $release): void
    {
        $query->active()
            ->notUpgradedTo($release)
            ->whereHas('users', fn (Builder $users) => $users->receivingReleaseEmails($release));
    }

    /**
     * Match delegates meeting any of the given filters within each group, and
     * every group at once. With no filters given, every delegate matches.
     *
     * @param  Builder<self>  $query
     * @param  list<DelegateFilter>  $filters
     */
    #[Scope]
    protected function filteredBy(Builder $query, array $filters): void
    {
        $groups = collect($filters)->groupBy(fn (DelegateFilter $filter) => $filter->group()->name);

        foreach ($groups as $group) {
            $query->where(function (Builder $query) use ($group): void {
                foreach ($group as $filter) {
                    $query->orWhere(fn (Builder $query) => match ($filter) {
                        DelegateFilter::Claimed => $query->claimed(),
                        DelegateFilter::Unclaimed => $query->unclaimed(),
                        DelegateFilter::Confirmed => $query->confirmed(),
                        DelegateFilter::NotConfirmed => $query->notConfirmed(),
                        DelegateFilter::Active => $query->withStatus(DelegateStatus::Active),
                        DelegateFilter::Standby => $query->withStatus(DelegateStatus::Standby),
                        DelegateFilter::Resigned => $query->withStatus(DelegateStatus::Resigned),
                    });
                }
            });
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'is_resigned' => 'boolean',
            'missed_blocks' => 'integer',
            'missed_block_height' => 'integer',
            'observed_at' => 'datetime',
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
     * Load whether and how often current owners were emailed about the
     * release since it was last published, and when a current owner was last
     * emailed about any.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withNotificationSummary(Builder $query, ?Release $release): void
    {
        $query
            ->withExists(['releaseNotificationsToCurrentOwners as is_notified' => fn (Builder $notifications) => self::aboutRelease($notifications, $release)])
            ->withCount(['releaseNotificationsToCurrentOwners as emails_sent' => fn (Builder $notifications) => self::aboutRelease($notifications, $release)])
            ->withMax('releaseNotificationsToCurrentOwners as last_notified_at', 'created_at')
            ->withCasts(['last_notified_at' => 'datetime']);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withConfirmationSummary(Builder $query, ?Release $release): void
    {
        $query
            ->withExists(['upgrades as is_upgraded' => fn (Builder $upgrades) => $release === null
                ? $upgrades->whereKey([])
                : $upgrades->whereBelongsTo($release)])
            ->withConfirmedVersion()
            ->addSelect(['confirmed_at' => self::lastConfirmedUpgrade()->select('delegate_upgrades.created_at')])
            ->withCasts(['confirmed_at' => 'datetime']);
    }

    /**
     * Correlated to the outer delegates query.
     *
     * @return Builder<DelegateUpgrade>
     */
    private static function lastConfirmedUpgrade(): Builder
    {
        return DelegateUpgrade::query()
            ->join('releases', 'releases.id', '=', 'delegate_upgrades.release_id')
            ->whereColumn('delegate_upgrades.delegate_id', 'delegates.id')
            ->whereNotNull('releases.published_at')
            ->latest('releases.published_at')
            ->limit(1);
    }

    /**
     * @param  Builder<ReleaseNotification>  $notifications
     */
    private static function aboutRelease(Builder $notifications, ?Release $release): void
    {
        if ($release === null) {
            $notifications->whereKey([]);

            return;
        }

        $notifications->sincePublished($release);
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
     * Match delegates that confirmed neither the release nor one published
     * after it. A later release carries the earlier one's changes, so a
     * delegate that skipped ahead is already on them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notUpgradedToOrPast(Builder $query, Release $release): void
    {
        $query->whereDoesntHave('upgrades', fn (Builder $upgrades) => $upgrades->whereHas(
            'release',
            fn (Builder $releases) => $releases->where(fn (Builder $releases) => $releases
                ->whereKey($release->id)
                ->orWhere('published_at', '>', $release->published_at)),
        ));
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
        $query->addSelect(['confirmed_version' => self::lastConfirmedUpgrade()->select('releases.version')]);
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
     * Match delegates not observed on-chain running the version, whether
     * observed on another one or not observed at all.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notObservedOn(Builder $query, string $version): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('observed_version')->orWhere('observed_version', '!=', $version));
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
