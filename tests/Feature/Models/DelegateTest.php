<?php

declare(strict_types=1);

use App\Enums\DelegateStatus;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Tests\Fixtures\TestDelegate;

it('should be named after its username, or its address without one', function () {
    $named = Delegate::factory()->make(TestDelegate::Alpha->attributes());
    $unnamed = Delegate::factory()->make(TestDelegate::Alpha->attributes(withUsername: false));

    expect($named->displayName())->toBe(TestDelegate::Alpha->username())
        ->and($unnamed->displayName())->toBe(TestDelegate::Alpha->address());
});

it('should order delegates by username with unnamed ones last by address', function () {
    Delegate::factory()->create(TestDelegate::Delta->attributes(withUsername: false));
    Delegate::factory()->create(TestDelegate::Charlie->attributes());
    Delegate::factory()->create(TestDelegate::Alpha->attributes(withUsername: false));
    Delegate::factory()->create(TestDelegate::Bravo->attributes());

    expect(Delegate::query()->orderByName()->get()->map->displayName()->all())->toBe([
        TestDelegate::Bravo->username(),
        TestDelegate::Charlie->username(),
        TestDelegate::Alpha->address(),
        TestDelegate::Delta->address(),
    ]);
});

it('should be active when ranked within the active delegate count', function (int $rank) {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $delegate = Delegate::factory()->make(['rank' => $rank]);

    expect($delegate->status())->toBe(DelegateStatus::Active);
})->with([
    'top rank' => 1,
    'last active rank' => 51,
]);

it('should be on standby when ranked outside the active delegate count', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $delegate = Delegate::factory()->make(['rank' => 52]);

    expect($delegate->status())->toBe(DelegateStatus::Standby);
});

it('should be resigned when the delegate has resigned', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $delegate = Delegate::factory()->resigned()->make();

    expect($delegate->status())->toBe(DelegateStatus::Resigned);
});

it('should be on standby when the active delegate count has not been synced', function () {
    $delegate = Delegate::factory()->make(['rank' => 1]);

    expect($delegate->status())->toBe(DelegateStatus::Standby);
});

it('should only match ranked delegates within the active set as active', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);

    Delegate::factory()->create(['username' => 'first', 'rank' => 1]);
    Delegate::factory()->create(['username' => 'second', 'rank' => 2]);
    Delegate::factory()->create(['username' => 'standby', 'rank' => 3]);
    Delegate::factory()->resigned()->create(['username' => 'resigned']);

    expect(Delegate::query()->active()->orderBy('rank')->pluck('username')->all())
        ->toBe(['first', 'second']);
});

it('should release its claim when the claiming user is deleted', function () {
    $delegate = Delegate::factory()->claimed()->create();

    $delegate->users()->sole()->delete();

    expect($delegate->fresh()->isClaimed())->toBeFalse();
});

it('should only count an email about the given release as notified', function () {
    $previous = Release::factory()->published()->create(['published_at' => now()->subMonth()]);
    $latest = Release::factory()->published()->create();
    $emailedAboutPrevious = Delegate::factory()->claimed()->notified($previous)->create();
    $emailedAboutLatest = Delegate::factory()->claimed()->notified($latest)->create();

    expect(withNotificationSummary($emailedAboutPrevious, $latest)->is_notified)->toBeFalse()
        ->and(withNotificationSummary($emailedAboutLatest, $latest)->is_notified)->toBeTrue()
        ->and(withNotificationSummary(Delegate::factory()->create(), $latest)->is_notified)->toBeFalse()
        ->and(withNotificationSummary($emailedAboutLatest, null)->is_notified)->toBeFalse();
});

it('should not count an email sent before the release was unpublished and published again', function () {
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed()->create();
    ReleaseNotification::factory()->for($delegate)->for($delegate->users()->sole())->for($release)->create(['created_at' => now()->subDay()]);

    expect(withNotificationSummary($delegate, $release)->is_notified)->toBeFalse();
});

it('should count the emails to its current owners about the release since it was published', function () {
    $release = Release::factory()->published()->create(['published_at' => now()->subWeek()]);
    $owner = User::factory()->create();
    $formerOwner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    ReleaseNotification::factory()->count(2)->for($delegate)->for($owner)->for($release)->create();
    ReleaseNotification::factory()->for($delegate)->for($owner)->for($release)->create(['created_at' => now()->subMonth()]);
    ReleaseNotification::factory()->for($delegate)->for($owner)->for(Release::factory()->published())->create();
    ReleaseNotification::factory()->for($delegate)->for($formerOwner)->for($release)->create();
    $delegate->users()->detach($formerOwner);

    expect(withNotificationSummary($delegate, $release)->emails_sent)->toBe(2)
        ->and(withNotificationSummary($delegate, null)->emails_sent)->toBe(0);
});

it('should report when it was last emailed about any release', function () {
    $this->freezeSecond();
    $delegate = Delegate::factory()->create();
    ReleaseNotification::factory()->for($delegate)->create(['created_at' => now()->subDays(5)]);
    ReleaseNotification::factory()->for($delegate)->create(['created_at' => now()->subDays(2)]);

    expect(withNotificationSummary($delegate, null)->last_notified_at)->toEqual(now()->subDays(2))
        ->and(withNotificationSummary(Delegate::factory()->create(), null)->last_notified_at)->toBeNull();
});

it('should not count emails to an account that no longer owns it', function () {
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed()->notified()->create();

    $delegate->users()->sync([User::factory()->create()->id]);

    expect(withNotificationSummary($delegate, $release)->is_notified)->toBeFalse()
        ->and(withNotificationSummary($delegate, $release)->last_notified_at)->toBeNull();
});

function withNotificationSummary(Delegate $delegate, ?Release $release): Delegate
{
    return Delegate::query()->withNotificationSummary($release)->findOrFail($delegate->id);
}
