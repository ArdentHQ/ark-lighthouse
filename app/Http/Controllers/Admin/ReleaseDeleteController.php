<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;

class ReleaseDeleteController extends Controller
{
    public function __invoke(Release $release): RedirectResponse
    {
        $release->delete();

        return to_route('admin.releases');
    }
}
