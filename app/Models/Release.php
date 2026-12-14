<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\BlockRate;
use App\Enums\ReleaseFilter;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use App\Models\Concerns\SearchesColumns;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $version
 * @property string|null $title
 * @property string|null $github_url
 * @property ReleaseType $type
 * @property string|null $notes
 * @property string|null $changelog
 * @property bool $notify_delegates
 * @property string|null $notification_send_id
 * @property Carbon|null $upgrade_threshold_notified_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['version', 'title', 'github_url', 'type', 'notes', 'changelog', 'notify_delegates', 'published_at'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    use SearchesColumns;

    /**
     * Milestones are linked by height so the link survives milestones being
     * removed and re-added by the milestone sync.
     *
     * @return BelongsToMany<Milestone, $this>
     */
    public function milestones(): BelongsToMany
    {
        return $this->belongsToMany(Milestone::class, 'milestone_release', 'release_id', 'milestone_height', 'id', 'height')
            ->withPivot(['announced_activates_at', 'reminded_at', 'activation_notified_at']);
    }

    /**
     * Record the activation estimate users were told about, so a later change
     * of the estimate can be announced. Left unrecorded when the chain cannot
     * be reached, so the milestone is announced later on its own.
     */
    public function recordAnnouncedMilestones(): void
    {
        $heights = $this->milestones()->pluck('height');
        $blockRate = $heights->isEmpty() ? null : BlockRate::current();

        if ($blockRate === null) {
            return;
        }

        $heights->each(fn (int $height): int => $this->milestones()->updateExistingPivot($height, [
            'announced_activates_at' => $blockRate->timeOfHeight($height),
        ]));
    }

    /**
     * @return HasMany<DelegateUpgrade, $this>
     */
    public function upgrades(): HasMany
    {
        return $this->hasMany(DelegateUpgrade::class);
    }

    /**
     * @return HasMany<ReleaseNotification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(ReleaseNotification::class);
    }

    /**
     * @return HasMany<PeerUpgradeDay, $this>
     */
    public function peerUpgradeDays(): HasMany
    {
        return $this->hasMany(PeerUpgradeDay::class);
    }

    /**
     * Emails queued by an earlier send no longer match the saved id, so they
     * skip themselves. A send is not an edit, so updated_at stays.
     */
    public function startNotificationSend(): string
    {
        $sendId = (string) Str::uuid();

        self::withoutTimestamps(fn () => $this->forceFill(['notification_send_id' => $sendId])->save());

        return $sendId;
    }

    /**
     * Joins the send in progress, since starting a new one would cancel the
     * emails it still has queued.
     */
    public function currentNotificationSend(): string
    {
        return $this->notification_send_id ?? $this->startNotificationSend();
    }

    public function status(): ReleaseStatus
    {
        return $this->published_at === null ? ReleaseStatus::Draft : ReleaseStatus::Published;
    }

    /**
     * The team notes as HTML, with raw HTML and unsafe links stripped.
     */
    public function notesHtml(): string
    {
        return self::markdownToHtml($this->notes ?? '');
    }

    /**
     * The GitHub changelog as HTML, with raw HTML and unsafe links stripped.
     */
    public function changelogHtml(): string
    {
        return self::markdownToHtml($this->changelog ?? '');
    }

    /**
     * The first line of the team notes as plain text, so Markdown syntax
     * doesn't show in the one-line summary.
     */
    public function summary(): string
    {
        $firstLine = array_find(array_map(trim(...), explode("\n", $this->notes ?? '')), fn (string $line): bool => $line !== '') ?? '';

        return trim(html_entity_decode(strip_tags(Str::markdown($firstLine, ['html_input' => 'strip'])), ENT_QUOTES | ENT_HTML5));
    }

    public static function latestPublished(): ?self
    {
        return self::query()->published()->latest('published_at')->first();
    }

    public static function latestPublishedVersion(): ?string
    {
        return self::query()->published()->latest('published_at')->value('version');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->whereNull('published_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, ReleaseStatus $status): void
    {
        match ($status) {
            ReleaseStatus::Published => $query->published(),
            ReleaseStatus::Draft => $query->draft(),
        };
    }

    private static function markdownToHtml(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /**
     * @return list<literal-string>
     */
    protected function searchableColumns(): array
    {
        return ['version', 'title'];
    }

    /**
     * Match published releases confirmed by as many active delegates as the
     * active set holds, so a match always reads as fully confirmed on its
     * card even while the delegate sync is incomplete. With no active set
     * yet, no release counts as confirmed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function allConfirmed(Builder $query): void
    {
        $activeCount = Delegate::activeCount();

        if ($activeCount === 0) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->published()->whereHas(
            'upgrades',
            fn (Builder $upgrades) => $upgrades->whereIn('delegate_id', Delegate::query()->active()->select('id')),
            '>=',
            $activeCount,
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withConfirmedCount(Builder $query): void
    {
        $query->withCount([
            'upgrades as confirmed_count' => fn (Builder $upgrades) => $upgrades->whereIn('delegate_id', Delegate::query()->active()->select('id')),
        ]);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<ReleaseFilter>  $filters
     */
    #[Scope]
    protected function filteredBy(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        $query->where(function (Builder $query) use ($filters): void {
            foreach ($filters as $filter) {
                $query->orWhere(fn (Builder $query) => match ($filter) {
                    ReleaseFilter::NetworkUpgrade => $query->where('type', ReleaseType::NetworkUpgrade),
                    ReleaseFilter::Regular => $query->where('type', ReleaseType::Regular),
                    ReleaseFilter::AllConfirmed => $query->allConfirmed(),
                });
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReleaseType::class,
            'notify_delegates' => 'boolean',
            'upgrade_threshold_notified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
