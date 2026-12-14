<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PeerObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An hourly count of the network peers running a release. Kept only until
 * its day is over and averaged into a peer upgrade day.
 *
 * @property int $id
 * @property int $release_id
 * @property int $peers
 * @property int $upgraded
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['release_id', 'peers', 'upgraded'])]
class PeerObservation extends Model
{
    /** @use HasFactory<PeerObservationFactory> */
    use HasFactory;

    /**
     * The release the peers were counted against.
     *
     * @return BelongsTo<Release, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    /**
     * The share of peers running the release, as a percentage.
     */
    public function percentage(): float
    {
        return $this->upgraded / $this->peers * 100;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'peers' => 'integer',
            'upgraded' => 'integer',
        ];
    }
}
