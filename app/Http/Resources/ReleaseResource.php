<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Data\BlockRate;
use App\Enums\ReleaseType;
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
     * Transform the resource into an array.
     *
     * @return array{id: int, version: string, title: string, type: string, status: string, summary: string, published_at: string|null, activation_height: int|null, activates_at: string|null, confirmed: int, active_count: int, required_confirmations: int|null}
     */
    public function toArray(Request $request): array
    {
        $activeCount = Delegate::activeCount();
        $activationHeight = $this->milestones->min('height');

        return [
            'id' => $this->id,
            'version' => $this->version,
            'title' => $this->title,
            'type' => $this->type->value,
            'status' => $this->status()->value,
            'summary' => $this->summary(),
            'published_at' => $this->published_at?->toIso8601String(),
            'activation_height' => $activationHeight,
            'activates_at' => $activationHeight === null
                ? null
                : BlockRate::current()?->estimateTimeOfHeight($activationHeight)->toIso8601String(),
            'confirmed' => $this->confirmed_count,
            'active_count' => $activeCount,
            'required_confirmations' => $this->type === ReleaseType::NetworkUpgrade
                ? intdiv(2 * $activeCount, 3) + 1
                : null,
        ];
    }

    /**
     * The first line of the team notes as plain text, so Markdown syntax
     * doesn't show in the one-line summary.
     */
    private function summary(): string
    {
        $firstLine = Str::of($this->notes)
            ->explode("\n")
            ->map(fn (string $line): string => trim($line))
            ->first(fn (string $line): bool => $line !== '', '');

        return trim(strip_tags(Str::markdown($firstLine, ['html_input' => 'strip'])));
    }
}
