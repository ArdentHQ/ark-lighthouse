<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Peer;
use App\Models\PeerObservation;
use App\Models\PeerUpgradeDay;
use App\Models\Release;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecordPeerUpgrades implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public int $uniqueFor = 3600;

    /**
     * Count the peers running the latest published release, then average the
     * counts of every finished day into that day's peer upgrade percentage.
     *
     * Peers come and go during the day, so a single count is a poor measure
     * of a whole day. Finished days are averaged on every run, so a missed run
     * only drops that hour's count.
     */
    public function handle(): void
    {
        $this->observe();
        $this->storeFinishedDays();
    }

    private function observe(): void
    {
        $release = Release::latestPublished();
        $peers = Peer::query()->count();

        if ($release === null || $peers === 0) {
            return;
        }

        PeerObservation::create([
            'release_id' => $release->id,
            'peers' => $peers,
            'upgraded' => Peer::query()->where('version', $release->version)->count(),
        ]);
    }

    private function storeFinishedDays(): void
    {
        $observations = PeerObservation::query()
            ->where('created_at', '<', today())
            ->get();

        if ($observations->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($observations): void {
            $observations
                ->groupBy(fn (PeerObservation $observation): string => $observation->release_id.'|'.$observation->created_at?->toDateString())
                ->each(function (Collection $dayObservations): void {
                    /** @var PeerObservation $first */
                    $first = $dayObservations->first();

                    PeerUpgradeDay::query()->updateOrCreate([
                        'release_id' => $first->release_id,
                        'date' => $first->created_at?->startOfDay(),
                    ], [
                        'percentage' => $dayObservations->avg(fn (PeerObservation $observation): float => $observation->percentage()),
                    ]);
                });

            PeerObservation::query()->whereKey($observations->modelKeys())->delete();
        });
    }
}
