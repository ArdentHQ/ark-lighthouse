<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['version', 'title', 'github_url', 'type', 'notes', 'changelog', 'notify_delegates', 'published_at'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    /**
     * The most recently published release, the one delegates are asked to upgrade to.
     */
    public static function latestPublished(): ?self
    {
        return self::query()->published()->latest('published_at')->first();
    }

    /**
     * The version of the most recently published release, if any.
     */
    public static function latestPublishedVersion(): ?string
    {
        return self::query()->published()->latest('published_at')->value('version');
    }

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
     * Match releases that have been published. Unpublished releases are drafts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at');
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
            'published_at' => 'datetime',
        ];
    }
}
