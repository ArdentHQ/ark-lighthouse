<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;

class ReleaseUnpublishController extends Controller
{
    public function __invoke(Release $release): RedirectResponse
    {
        abort_if($release->published_at === null, 409);

        $release->forceFill(['published_at' => null, 'notification_send_id' => null])->save();

        return to_route('admin.releases');
    }
}
