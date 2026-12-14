<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PeerUpgradeDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The average share of network peers that ran a release over a whole day.
 *
 * @property int $id
 * @property int $release_id
 * @property Carbon $date
 * @property float $percentage
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['release_id', 'date', 'percentage'])]
class PeerUpgradeDay extends Model
{
    /** @use HasFactory<PeerUpgradeDayFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'percentage' => 'float',
        ];
    }
}
