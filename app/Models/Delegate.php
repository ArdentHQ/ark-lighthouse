<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DelegateStatus;
use Database\Factories\DelegateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property int|null $user_id
 * @property Carbon|null $notified_at
 * @property string|null $observed_version
 * @property Carbon|null $observed_at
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
            'observed_at' => 'datetime',
        ];
    }

    /**
     * The account that claimed the delegate, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * Whether an account has claimed the delegate.
     */
    public function isClaimed(): bool
    {
        return $this->user_id !== null;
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
