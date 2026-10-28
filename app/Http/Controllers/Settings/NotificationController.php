<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    /**
     * Update the optional notifications. Mandatory releases are always sent.
     */
    public function update(NotificationUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill($request->validated())->save();

        return back();
    }
}
