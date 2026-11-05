<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class SyncMilestones implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    /**
     * Rows are keyed by height because a single upsert statement cannot
     * touch the same height twice.
     */
    public function handle(): void
    {
        $milestones = Http::acceptJson()
            ->timeout(10)
            ->retry(3, 1000)
            ->get(config()->string('services.ark.milestones_url'))
            ->json();

        if (! $this->isMilestoneList($milestones)) {
            throw new UnexpectedValueException('The milestones file is empty or malformed.');
        }

        $rows = [];

        foreach ($milestones as $milestone) {
            $rows[$milestone['height']] = [
                'height' => $milestone['height'],
                'settings' => json_encode(array_diff_key($milestone, ['height' => true]), JSON_THROW_ON_ERROR),
                'removed_at' => null,
            ];
        }

        DB::transaction(function () use ($rows): void {
            Milestone::upsert(array_values($rows), ['height'], ['settings', 'removed_at']);

            $this->removeMissingMilestones(array_keys($rows));
        });
    }

    /**
     * @param  list<int>  $heights
     */
    private function removeMissingMilestones(array $heights): void
    {
        $missing = Milestone::query()->whereNotIn('height', $heights);

        $missing->clone()
            ->whereDoesntHave('releases', fn (Builder $releases) => $releases->published())
            ->delete();

        $missing->clone()
            ->whereNull('removed_at')
            ->update(['removed_at' => now()]);
    }

    /**
     * @phpstan-assert-if-true non-empty-list<array{height: int}&array<string, mixed>> $milestones
     */
    private function isMilestoneList(mixed $milestones): bool
    {
        return is_array($milestones)
            && $milestones !== []
            && array_is_list($milestones)
            && array_all($milestones, fn (mixed $milestone): bool => is_array($milestone) && is_int($milestone['height'] ?? null));
    }
}
