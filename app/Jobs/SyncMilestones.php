<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        $url = config()->string('services.ark.milestones_url');

        $file = Http::acceptJson()
            ->when($this->gitHubTokenFor($url), fn (PendingRequest $request, string $token) => $request->withToken($token))
            ->timeout(10)
            ->retry(3, 1000)
            ->get($url)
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

        $newlyRemovedHeights = $missing->clone()->whereNull('removed_at')->pluck('height')->all();

        if ($newlyRemovedHeights === []) {
            return;
        }

        Milestone::query()->whereIn('height', $newlyRemovedHeights)->update(['removed_at' => now()]);

        Log::warning('Milestones assigned to a published release were removed from the milestones file', ['heights' => $newlyRemovedHeights]);
    }

    private function gitHubTokenFor(string $url): ?string
    {
        $token = config('services.github.token');

        if (! is_string($token) || $token === '') {
            return null;
        }

        return in_array(parse_url($url, PHP_URL_HOST), ['raw.githubusercontent.com', 'api.github.com'], true) ? $token : null;
    }

    /**
     * Take the milestone list out of whichever file the configured URL serves.
     *
     * ARK publishes a file that is nothing but that list. Mainsail publishes a
     * whole network configuration, where the same list sits under a
     * `milestones` key beside the genesis block and the network id. Unwrapping
     * the second shape here lets one job read either network's file.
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
