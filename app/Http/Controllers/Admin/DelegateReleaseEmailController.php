<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DelegateReleaseEmailController extends Controller
{
    public function __invoke(Delegate $delegate): JsonResponse
    {
        $release = Release::latestPublished();

        abort_if($release === null || $delegate->is_resigned, 409);
        abort_if($delegate->upgrades()->whereBelongsTo($release)->exists(), 409);

        $recipients = $delegate->users()->receivingReleaseEmails($release)->get();

        if ($recipients->isEmpty()) {
            return response()->json([
                'type' => 'error',
                'title' => __('Email not sent'),
                'message' => __('No owner of :delegate can receive release emails. They may be unverified or opted out.', ['delegate' => $delegate->displayName()]),
            ]);
        }

        $sendId = $release->currentNotificationSend();

        $recipients->each(fn (User $user) => SendReleaseEmail::dispatch($release, $user, $sendId));

        return response()->json([
            'type' => 'success',
            'title' => __('Email sent'),
            'message' => trans_choice(
                'The owner of :delegate is being emailed about Core :version.|The :count owners of :delegate are being emailed about Core :version.',
                $recipients->count(),
                ['delegate' => $delegate->displayName(), 'version' => $release->version],
            ),
        ]);
    }
}
