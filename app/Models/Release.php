<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $version
 * @property string $title
 * @property string $github_url
 * @property ReleaseType $type
 * @property int|null $milestone_height
 * @property string $notes
 * @property string $changelog
 * @property bool $notify_delegates
 * @property ReleaseStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['version', 'title', 'github_url', 'type', 'milestone_height', 'notes', 'changelog', 'notify_delegates', 'status', 'published_at'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    /**
     * The milestone is linked by height so the link survives milestones being
     * removed and re-added by the milestone sync.
     *
     * @return BelongsTo<Milestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class, 'milestone_height', 'height');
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
            'milestone_height' => 'integer',
            'notify_delegates' => 'boolean',
            'status' => ReleaseStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
