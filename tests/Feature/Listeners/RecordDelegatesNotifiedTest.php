<?php

declare(strict_types=1);

use App\Jobs\NotifyDelegatesOfRelease;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => fakeBlockRate(height: 30_000_000));

it('should mark delegates as notified once their release email is sent', function () {
    $this->freezeSecond();
    $emailed = Delegate::factory()->claimed()->create();
    $unclaimed = Delegate::factory()->create();

    NotifyDelegatesOfRelease::dispatch(Release::factory()->published()->create());

    expect($emailed->refresh()->notified_at)->toEqual(now())
        ->and($unclaimed->refresh()->notified_at)->toBeNull();
});

it('should not mark delegates as notified while their release email is waiting to be sent', function () {
    Mail::fake();
    $delegate = Delegate::factory()->claimed()->create();

    NotifyDelegatesOfRelease::dispatch(Release::factory()->published()->create());

    expect($delegate->refresh()->notified_at)->toBeNull();
});

it('should ignore other emails', function () {
    $delegate = Delegate::factory()->claimed()->create();

    Mail::raw('Hello', fn ($message) => $message->to('someone@example.com'));

    expect($delegate->refresh()->notified_at)->toBeNull();
});
