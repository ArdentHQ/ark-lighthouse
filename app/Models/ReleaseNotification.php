<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ReleaseNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * One row for each delegate an email covered. Kept as history: every send
 * adds rows, including re-sends of an updated release.
 *
 * @property int $id
 * @property int $user_id
 * @property int $delegate_id
 * @property int $release_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'delegate_id', 'release_id'])]
class ReleaseNotification extends Model
{
    /** @use HasFactory<ReleaseNotificationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Delegate, $this>
     */
    public function delegate(): BelongsTo
    {
        return $this->belongsTo(Delegate::class);
    }

    /**
     * @return BelongsTo<Release, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toCurrentOwner(Builder $query): void
    {
        $query->whereExists(fn (QueryBuilder $owners) => $owners
            ->selectRaw('1')
            ->from('delegate_user')
            ->whereColumn('delegate_user.delegate_id', 'release_notifications.delegate_id')
            ->whereColumn('delegate_user.user_id', 'release_notifications.user_id'));
    }

    /**
     * Emails about the release since it was last published, so emails sent
     * before it was unpublished no longer count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sincePublished(Builder $query, Release $release): void
    {
        $query->whereBelongsTo($release)->where('created_at', '>=', $release->published_at);
    }
}
