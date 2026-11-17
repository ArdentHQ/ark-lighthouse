<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Mail\ActiveSetChanged;
use App\Mail\ConfirmNewEmailAddress;
use App\Mail\EmailAddressChanged;
use App\Mail\MilestoneReminder;
use App\Mail\MissedBlock;
use App\Mail\ReleasePublished;
use App\Mail\ResetPassword;
use App\Mail\VerifyEmailAddress;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('rejects an unknown email address', function (): void {
    Mail::fake();

    $this->artisan('mail:preview', ['--to' => 'nobody@example.com'])
        ->expectsOutputToContain('No user found with email nobody@example.com')
        ->assertFailed();

    Mail::assertNothingSent();
});

it('rejects a user with no claimed delegates', function (): void {
    Mail::fake();
    $user = User::factory()->create(['email' => 'unclaimed@example.com']);

    $this->artisan('mail:preview', ['--to' => $user->email])
        ->expectsOutputToContain('has no claimed delegates')
        ->assertFailed();

    Mail::assertNothingSent();
});

it('sends all ten email templates when releases are present', function (): void {
    Mail::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Release::factory()->published()->create(['type' => ReleaseType::Regular]);
    Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);

    $this->artisan('mail:preview', ['--to' => $user->email])
        ->assertSuccessful();

    Mail::assertSent(ActiveSetChanged::class, 2);
    Mail::assertSent(MissedBlock::class);
    Mail::assertSent(MilestoneReminder::class);
    Mail::assertSent(ReleasePublished::class, 2);
    Mail::assertSent(VerifyEmailAddress::class);
    Mail::assertSent(ConfirmNewEmailAddress::class);
    Mail::assertSent(EmailAddressChanged::class);
    Mail::assertSent(ResetPassword::class);
});

it('skips release emails and warns when no releases exist', function (): void {
    Mail::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();

    $this->artisan('mail:preview', ['--to' => $user->email])
        ->expectsOutputToContain('Release (regular): skipped')
        ->expectsOutputToContain('Release (network upgrade): skipped')
        ->assertSuccessful();

    Mail::assertNotSent(ReleasePublished::class);
    Mail::assertSent(ActiveSetChanged::class, 2);
    Mail::assertSent(MissedBlock::class);
    Mail::assertSent(MilestoneReminder::class);
    Mail::assertSent(VerifyEmailAddress::class);
    Mail::assertSent(ConfirmNewEmailAddress::class);
    Mail::assertSent(EmailAddressChanged::class);
    Mail::assertSent(ResetPassword::class);
});
