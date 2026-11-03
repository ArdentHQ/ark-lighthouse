<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Data\ActiveSetConfirmations;
use App\Data\BlockRate;
use App\Data\MilestoneActivation;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Release
 *
 * @property int $confirmed_count
 */
class ReleaseResource extends JsonResource
{
    /**
     * @return array{id: int, version: string, title: string|null, type: string, status: string, summary: string, github_url: string|null, notes: string|null, notify_delegates: bool, milestone_heights: list<int>, milestones: list<array{height: int, activatesAt: string}>, published_at: string|null, activation_height: int|null, activates_at: string|null, confirmed: int, active_count: int, required_confirmations: int}
     */
    public function toArray(Request $request): array
    {
        $activeCount = Delegate::activeCount();
        $activationHeight = $this->milestones->min('height');
        $blockRate = BlockRate::current();
        /** @var list<int> $milestoneHeights */
        $milestoneHeights = $this->milestones->pluck('height')->sort()->values()->all();

        return [
            'id' => $this->id,
            'version' => $this->version,
            'title' => $this->title,
            'type' => $this->type->value,
            'status' => $this->status()->value,
            'summary' => $this->summary(),
            'github_url' => $this->github_url,
            'notes' => $this->notes,
            'notify_delegates' => $this->notify_delegates,
            'milestone_heights' => $milestoneHeights,
            'milestones' => $blockRate === null ? [] : array_map(
                fn (int $height): array => MilestoneActivation::estimate($height, $blockRate)->toArray(),
                $milestoneHeights,
            ),
            'published_at' => $this->published_at?->toIso8601String(),
            'activation_height' => $activationHeight,
            'activates_at' => $activationHeight === null
                ? null
                : $blockRate?->timeOfHeight($activationHeight)->toIso8601String(),
            'confirmed' => $this->confirmed_count,
            'active_count' => $activeCount,
            'required_confirmations' => ActiveSetConfirmations::majorityThreshold($activeCount),
        ];
    }

    /**
     * The first line of the team notes as plain text, so Markdown syntax
     * doesn't show in the one-line summary.
     */
    private function summary(): string
    {
        $firstLine = array_find(array_map(trim(...), explode("\n", $this->notes ?? '')), fn (string $line): bool => $line !== '') ?? '';

        return trim(html_entity_decode(strip_tags(Str::markdown($firstLine, ['html_input' => 'strip'])), ENT_QUOTES | ENT_HTML5));
    }
}
