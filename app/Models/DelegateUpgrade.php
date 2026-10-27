<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DelegateUpgradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A delegate's confirmation that it upgraded to a release. Kept as history:
 * a later upgrade adds a row and never replaces an earlier one.
 *
 * @property int $id
 * @property int $delegate_id
 * @property int $release_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['release_id'])]
class DelegateUpgrade extends Model
{
    /** @use HasFactory<DelegateUpgradeFactory> */
    use HasFactory;

    /**
     * The delegate that upgraded.
     *
     * @return BelongsTo<Delegate, $this>
     */
    public function delegate(): BelongsTo
    {
        return $this->belongsTo(Delegate::class);
    }

    /**
     * The release the delegate upgraded to.
     *
     * @return BelongsTo<Release, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }
}
