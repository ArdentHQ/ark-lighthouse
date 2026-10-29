<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DelegateFilter;
use App\Enums\DelegateStatus;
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
 * @property Carbon|null $notified_at
 * @property string|null $observed_ip
 * @property string|null $observed_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'address', 'public_key', 'rank', 'is_resigned'])]
class Delegate extends Model
{
    /** @use HasFactory<DelegateFactory> */
    use HasFactory;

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
     * Match delegates whose name, address, or public key contains the term,
     * ignoring case. LIKE wildcards in the term are escaped so characters
     * such as the underscore common in usernames match literally.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach (['username', 'address', 'public_key'] as $column) {
                $query->orWhereRaw("lower({$column}) like ? escape ?", [$pattern, '\\']);
            }
        });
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
     * Match delegates with the given status.
     *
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
     * Match delegates that an account has claimed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function claimed(Builder $query): void
    {
        $query->has('users');
    }

    /**
     * Match delegates that no account has claimed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unclaimed(Builder $query): void
    {
        $query->doesntHave('users');
    }

    /**
     * Match claimed delegates that have not confirmed the latest release.
     * Release confirmations are not stored yet, so every claimed delegate
     * matches.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notConfirmed(Builder $query): void
    {
        $query->claimed();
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'is_resigned' => 'boolean',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * The releases the delegate has confirmed upgrading to.
     *
     * @return HasMany<DelegateUpgrade, $this>
     */
    public function upgrades(): HasMany
    {
        return $this->hasMany(DelegateUpgrade::class);
    }

    /**
     * Match delegates that have confirmed upgrading to the release.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upgradedTo(Builder $query, Release $release): void
    {
        $query->whereHas('upgrades', fn (Builder $query) => $query->whereBelongsTo($release));
    }

    /**
     * Match delegates that have not confirmed upgrading to the release.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notUpgradedTo(Builder $query, Release $release): void
    {
        $query->whereDoesntHave('upgrades', fn (Builder $query) => $query->whereBelongsTo($release));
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

    /**
     * Whether an account has claimed the delegate.
     */
    public function isClaimed(): bool
    {
        if ($this->relationLoaded('users')) {
            return $this->users->isNotEmpty();
        }

        $usersExist = $this->getAttribute('users_exists');

        return is_bool($usersExist) ? $usersExist : $this->users()->exists();
    }

    /**
     * Whether the delegate has been notified about the latest release.
     */
    public function isNotified(): bool
    {
        return $this->notified_at !== null;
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
