<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\ActiveSetChanged;
use App\Mail\EmailAddressChanged;
use App\Mail\MilestoneReminder;
use App\Mail\MissedBlock;
use App\Mail\ReleasePublished;
use App\Mail\ResetPassword;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Mail;

#[Signature('mail:preview {--to= : Email address to send to (defaults to user@example.com)}')]
#[Description('Send one of every email template to Mailpit for review')]
class PreviewMails extends Command
{
    public function handle(): int
    {
        $toOption = $this->option('to');
        $to = is_string($toOption) ? $toOption : 'user@example.com';

        $user = User::where('email', $to)->first();

        if ($user === null) {
            $this->error("No user found with email {$to}. Pass --to= with an existing user's email.");

            return self::FAILURE;
        }

        $delegate = Delegate::whereHas('users', fn ($q) => $q->where('users.id', $user->id))->first();

        if ($delegate === null) {
            $this->error("User {$to} has no claimed delegates. Claim one first or pick a different user.");

            return self::FAILURE;
        }

        $delegates = Delegate::whereHas('users', fn ($q) => $q->where('users.id', $user->id))->get();
        $dashboard = route('dashboard');

        $this->send('Active set joined', fn () => Mail::to($to)->send(
            new ActiveSetChanged($delegate, true, 5, $dashboard),
        ));

        $this->send('Active set left', fn () => Mail::to($to)->send(
            new ActiveSetChanged($delegate, false, 54, $dashboard),
        ));

        $this->send('Missed block', fn () => Mail::to($to)->send(
            new MissedBlock($delegate, 38_000_000, CarbonImmutable::now(), $dashboard),
        ));

        $this->send('Milestone reminder', fn () => Mail::to($to)->send(
            new MilestoneReminder('3.6.2', 38_000_000, CarbonImmutable::now()->addHours(12), $delegates, $dashboard),
        ));

        $regularRelease = Release::where('type', ReleaseType::Regular)->first();
        if ($regularRelease !== null) {
            $this->send('Release (regular)', fn () => Mail::to($to)->send(
                new ReleasePublished($regularRelease, new EloquentCollection, null, $dashboard),
            ));
        } else {
            $this->warn('Release (regular): skipped - no regular release in database');
        }

        $upgradeRelease = Release::where('type', ReleaseType::NetworkUpgrade)->orderByDesc('id')->first();
        if ($upgradeRelease !== null) {
            $this->send('Release (network upgrade)', fn () => Mail::to($to)->send(
                new ReleasePublished($upgradeRelease, $delegates, new MilestoneActivation(38_000_000, CarbonImmutable::now()->addDays(3)), $dashboard),
            ));
        } else {
            $this->warn('Release (network upgrade): skipped - no network upgrade release in database');
        }

        // VerifyEmailAddress and ConfirmNewEmailAddress are added by PR #141.
        // VerifyEmailAddress and ConfirmNewEmailAddress are added by PR #141.
        if (class_exists('App\Mail\VerifyEmailAddress')) {
            $this->send('Verify email address', fn () => Mail::to($to)->send(new ('App\Mail\VerifyEmailAddress')($dashboard)));
        } else {
            $this->warn('Verify email address: skipped - class not available yet (added in PR #141)');
        }

        if (class_exists('App\Mail\ConfirmNewEmailAddress')) {
            $this->send('Confirm new email address', fn () => Mail::to($to)->send(new ('App\Mail\ConfirmNewEmailAddress')('new@example.com', $dashboard)));
        } else {
            $this->warn('Confirm new email address: skipped - class not available yet (added in PR #141)');
        }

        $this->send('Email address changed', fn () => Mail::to($to)->send(
            new EmailAddressChanged($to, 'new@example.com'),
        ));

        $this->send('Reset password', fn () => Mail::to($to)->send(
            new ResetPassword($dashboard),
        ));

        $this->newLine();
        $this->line('Open Mailpit: http://127.0.0.1:8025');

        return self::SUCCESS;
    }

    private function send(string $label, \Closure $fn): void
    {
        $fn();
        $this->line("  <info>✓</info> {$label}");
    }
}
