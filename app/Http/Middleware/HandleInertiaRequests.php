<?php

namespace App\Http\Middleware;

use App\Data\UserPermissions;
use App\Networks\Network;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private readonly Network $network) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'network' => [
                'singular' => $this->network->delegateTermSingular(),
                'plural' => $this->network->delegateTermPlural(),
                'software' => $this->network->nodeSoftwareName(),
            ],
            'arkVault' => [
                'url' => config()->string('services.ark.vault.url'),
                'signMessageGuideUrl' => config()->string('services.ark.vault.sign_message_guide_url'),
            ],
            'auth' => [
                'user' => $user,
                'permissions' => UserPermissions::forRole($user?->role),
                'delegatesCount' => fn (): int => $user?->delegates()->count() ?? 0,
            ],
            'unclaimedDelegates' => fn (): array => $user === null ? [] : $user->unreadNotifications()
                ->where('type', DelegateUnclaimedAfterResigning::class)
                ->oldest()
                ->get()
                ->map(fn (DatabaseNotification $notification): string => $notification->data['username'] ?? $notification->data['address'])
                ->unique()
                ->values()
                ->all(),
            'unreadNotificationsCount' => fn (): int => $user?->centerNotifications()->whereNull('read_at')->count() ?? 0,
        ];
    }
}
