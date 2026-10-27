<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $version
 * @property string $title
 * @property string $github_url
 * @property ReleaseType $type
 * @property string $notes
 * @property string $changelog
 * @property bool $notify_delegates
 * @property ReleaseStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['version', 'title', 'github_url', 'type', 'notes', 'changelog', 'notify_delegates', 'status', 'published_at'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    /**
     * Milestones are linked by height so the link survives milestones being
     * removed and re-added by the milestone sync.
     *
     * @return BelongsToMany<Milestone, $this>
     */
    public function milestones(): BelongsToMany
    {
        return $this->belongsToMany(Milestone::class, 'milestone_release', 'release_id', 'milestone_height', 'id', 'height');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReleaseType::class,
            'notify_delegates' => 'boolean',
            'status' => ReleaseStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
