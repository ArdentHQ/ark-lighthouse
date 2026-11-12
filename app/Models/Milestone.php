<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $height
 * @property array<string, mixed> $settings
 * @property Carbon|null $removed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['height', 'settings'])]
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    /**
     * The link table holds each height once, so a milestone belongs to at
     * most one release.
     *
     * @return BelongsToMany<Release, $this>
     */
    public function releases(): BelongsToMany
    {
        return $this->belongsToMany(Release::class, 'milestone_release', 'milestone_height', 'release_id', 'height', 'id');
    }

    /**
     * Links held by the given release still count as available, so a draft
     * can be published with its own milestones.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableAbove(Builder $query, int $height, ?Release $linkedTo = null): void
    {
        $query->where('height', '>', $height)
            ->whereNull('removed_at')
            ->whereNotIn('height', DB::table('milestone_release')
                ->when($linkedTo, fn (QueryBuilder $links, Release $release) => $links->where('release_id', '!=', $release->id))
                ->select('milestone_height'))
            ->orderBy('height');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'height' => 'integer',
            'settings' => 'array',
            'removed_at' => 'datetime',
        ];
    }
}
