<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\NotifyDelegatesOfRelease;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    Bus::fake();
    fakeBlockRate(height: 30_000_000);
});

/**
 * @return Collection<int, SendReleaseEmail>
 */
function queuedReleaseEmails(): Collection
{
    return collect(Bus::dispatchedBatches())->flatMap(fn ($batch) => $batch->jobs);
}

it('should queue an email for each user managing an unresigned delegate', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();

    new NotifyDelegatesOfRelease($release)->handle();

    expect(queuedReleaseEmails())->toHaveCount(1)
        ->and(queuedReleaseEmails()->sole()->user->is($user))->toBeTrue()
        ->and(queuedReleaseEmails()->sole()->release->is($release))->toBeTrue()
        ->and(queuedReleaseEmails()->sole()->isUpdate)->toBeFalse();
});

it('should send each group of emails five minutes after the previous one', function () {
    $this->freezeSecond();
    Delegate::factory()->count(201)->claimed()->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create())->handle();

    $sendTimes = queuedReleaseEmails()->countBy(fn (SendReleaseEmail $job): string => $job->delay->toDateTimeString());

    expect($sendTimes->all())->toBe([
        now()->toDateTimeString() => 100,
        now()->addMinutes(5)->toDateTimeString() => 100,
        now()->addMinutes(10)->toDateTimeString() => 1,
    ]);
});

it('should keep sending the rest of the emails when one fails', function () {
    Delegate::factory()->claimed()->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create())->handle();

    expect(collect(Bus::dispatchedBatches())->sole()->allowsFailures())->toBeTrue();
});

it('should cancel the emails still waiting from the previous send', function () {
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();

    new NotifyDelegatesOfRelease($release)->handle();
    $previousBatchId = $release->refresh()->notification_batch_id;

    new NotifyDelegatesOfRelease($release, isUpdate: true)->handle();

    expect(Bus::findBatch($previousBatchId)->cancelled())->toBeTrue()
        ->and($release->refresh()->notification_batch_id)->not->toBe($previousBatchId)
        ->and(Bus::findBatch($release->notification_batch_id)->cancelled())->toBeFalse()
        ->and(queuedReleaseEmails()->last()->isUpdate)->toBeTrue();
});

it('should include the activation of the nearest milestone', function () {
    Milestone::factory()->create(['height' => 30_010_800]);
    Milestone::factory()->create(['height' => 30_005_400]);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach([30_010_800, 30_005_400]);
    Delegate::factory()->claimed()->create();

    new NotifyDelegatesOfRelease($release)->handle();

    expect(queuedReleaseEmails()->sole()->activation?->height)->toBe(30_005_400);
});

it('should not email users without a verified email or an unresigned delegate', function () {
    Delegate::factory()->claimed(User::factory()->unverified()->create())->create();
    Delegate::factory()->claimed()->resigned()->create();
    User::factory()->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create())->handle();

    Bus::assertNothingBatched();
});

it('should respect the release preference for regular releases only', function (ReleaseType $type, int $expected) {
    Delegate::factory()->claimed(User::factory()->create(['notify_releases' => false]))->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create(['type' => $type]))->handle();

    expect(queuedReleaseEmails())->toHaveCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);
