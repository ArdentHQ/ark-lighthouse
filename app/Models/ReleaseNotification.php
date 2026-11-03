<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ReleaseNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kept as history: every send adds a row, including re-sends of an updated
 * release.
 *
 * @property int $id
 * @property int $delegate_id
 * @property int $release_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['delegate_id', 'release_id'])]
class ReleaseNotification extends Model
{
    /** @use HasFactory<ReleaseNotificationFactory> */
    use HasFactory;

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
}
