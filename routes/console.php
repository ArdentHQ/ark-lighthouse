<?php

use App\Jobs\NotifyMilestoneProgress;
use App\Jobs\NotifyUpgradeThresholdReached;
use App\Jobs\ObserveDelegateVersions;
use App\Jobs\SyncBlogPosts;
use App\Jobs\SyncDelegates;
use App\Jobs\SyncMilestones;
use App\Jobs\SyncPeers;
use App\Jobs\TrackMissedBlocks;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new SyncDelegates)->hourly();

Schedule::job(new SyncBlogPosts)->hourly();

Schedule::job(new SyncMilestones)->daily();

Schedule::job(new ObserveDelegateVersions)->dailyAt('08:00');

Schedule::job(new SyncPeers)->everyFifteenMinutes();

Schedule::job(new NotifyMilestoneProgress)->everyFifteenMinutes();

Schedule::job(new NotifyUpgradeThresholdReached)->everyFifteenMinutes();

Schedule::job(new TrackMissedBlocks)->everyFiveMinutes();

Schedule::command('horizon:snapshot')
    ->everyFiveMinutes()
    ->description('Capture Horizon queue metrics');
