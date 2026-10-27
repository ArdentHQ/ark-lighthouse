<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $height
 * @property array<string, mixed> $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['height', 'settings'])]
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    /**
     * Milestones above the given chain height that no release has claimed yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableAbove(Builder $query, int $height): void
    {
        $query->where('height', '>', $height)
            ->whereNotIn('height', DB::table('milestone_release')->select('milestone_height'))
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
        ];
    }
}
