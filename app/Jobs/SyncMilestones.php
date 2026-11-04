<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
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
        $file = Http::acceptJson()
            ->timeout(10)
            ->retry(3, 1000)
            ->get(config()->string('services.ark.milestones_url'))
            ->json();

        $milestones = $this->milestoneList($file);

        if (! $this->isMilestoneList($milestones)) {
            throw new UnexpectedValueException('The milestones file is empty or malformed.');
        }

        $rows = [];

        foreach ($milestones as $milestone) {
            $rows[$milestone['height']] = [
                'height' => $milestone['height'],
                'settings' => json_encode(array_diff_key($milestone, ['height' => true]), JSON_THROW_ON_ERROR),
            ];
        }

        DB::transaction(function () use ($rows): void {
            Milestone::upsert(array_values($rows), ['height'], ['settings']);
            Milestone::query()->whereNotIn('height', array_keys($rows))->delete();
        });
    }

    /**
     * A milestones file holds the list on its own. A network configuration file
     * keeps the same list under a `milestones` key, so both give one job.
     */
    private function milestoneList(mixed $file): mixed
    {
        if (is_array($file) && ! array_is_list($file) && is_array($file['milestones'] ?? null)) {
            return $file['milestones'];
        }

        return $file;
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
