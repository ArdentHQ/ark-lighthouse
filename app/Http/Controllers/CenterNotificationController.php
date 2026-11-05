<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\CenterNotificationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CenterNotificationController extends Controller
{
    private const int DEFAULT_LIMIT = 50;

    private const int MAX_LIMIT = 100;

    /**
     * List the newest notifications in the user's notification center.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ]);

        /** @var User $user */
        $user = $request->user();

        $notifications = $user->centerNotifications()
            ->limit($request->integer('limit', self::DEFAULT_LIMIT))
            ->get();

        return response()->json([
            'notifications' => CenterNotificationResource::collection($notifications)->resolve($request),
            'unread_count' => $user->centerNotifications()->whereNull('read_at')->count(),
        ]);
    }
}
