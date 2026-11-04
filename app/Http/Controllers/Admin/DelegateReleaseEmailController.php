<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DelegateReleaseEmailController extends Controller
{
    /**
     * Email the latest published release to the delegate's owners right away.
     * It joins the send in progress, so the emails still queued by it keep
     * going and an unpublish stops this one too.
     */
    public function __invoke(Delegate $delegate): RedirectResponse
    {
        $release = Release::latestPublished();

        abort_if($release === null || $delegate->is_resigned, 409);

        $recipients = $delegate->users()->receivingReleaseEmails($release)->get();

        if ($recipients->isEmpty()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'title' => __('Email not sent'),
                'message' => __('No owner of :delegate can receive release emails. They may be unverified or opted out.', ['delegate' => $delegate->username]),
            ]);

            return back();
        }

        $sendId = $release->currentNotificationSend();

        $recipients->each(fn (User $user) => SendReleaseEmail::dispatch($release, $user, $sendId));

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Email sent'),
            'message' => trans_choice(
                'The owner of :delegate is being emailed about Core :version.|The :count owners of :delegate are being emailed about Core :version.',
                $recipients->count(),
                ['delegate' => $delegate->username, 'version' => $release->version],
            ),
        ]);

        return back();
    }
}
