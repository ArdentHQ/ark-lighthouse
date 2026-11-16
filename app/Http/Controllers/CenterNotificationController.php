<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\CenterNotificationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CenterNotificationController extends Controller
{
    private const int DEFAULT_LIMIT = 50;

    private const int MAX_LIMIT = 100;

    /**
     * List the newest notifications in the user's notification center, sending
     * browser visits to the dashboard since the list is only served as JSON.
     */
    public function index(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return to_route('dashboard');
        }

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

    /**
     * Mark one of the user's notifications as read.
     */
    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        $user = $this->user($request);

        $user->centerNotifications()->findOrFail($notification)->markAsRead();

        return $this->unreadCount($user);
    }

    /**
     * Mark every notification of the user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $user->centerNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return $this->unreadCount($user);
    }

    /**
     * Delete one of the user's notifications.
     */
    public function destroy(Request $request, string $notification): JsonResponse
    {
        $user = $this->user($request);

        $user->centerNotifications()->findOrFail($notification)->delete();

        return $this->unreadCount($user);
    }

    /**
     * Delete every notification of the user.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $user->centerNotifications()->delete();

        return $this->unreadCount($user);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function unreadCount(User $user): JsonResponse
    {
        return response()->json([
            'unread_count' => $user->centerNotifications()->whereNull('read_at')->count(),
        ]);
    }
}
