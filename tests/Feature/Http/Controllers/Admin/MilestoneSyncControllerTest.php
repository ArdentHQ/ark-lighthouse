<?php

declare(strict_types=1);

use App\Models\Milestone;
use App\Models\User;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Http::preventStrayRequests();
    Sleep::fake();
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.milestones.sync'))
        ->assertForbidden();
});

it('should load the latest milestones and return to the previous page', function () {
    Http::fake([config()->string('services.ark.milestones_url') => Http::response([
        ['height' => 1, 'reward' => 0],
        ['height' => 75600, 'reward' => 200000000],
    ])]);

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.releases'))
        ->post(route('admin.milestones.sync'))
        ->assertRedirect(route('admin.releases'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.title', 'Milestones refreshed');

    expect(Milestone::query()->pluck('height')->all())->toEqualCanonicalizing([1, 75600]);
});

it('should keep the stored milestones and report the failure when they cannot be loaded', function (PromiseInterface|Closure $response, string $exception) {
    Exceptions::fake();
    $milestone = Milestone::factory()->create();

    Http::fake([config()->string('services.ark.milestones_url') => $response]);

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.releases'))
        ->post(route('admin.milestones.sync'))
        ->assertRedirect(route('admin.releases'))
        ->assertInertiaFlash('toast.type', 'error')
        ->assertInertiaFlash('toast.title', 'Milestones not refreshed');

    $this->assertModelExists($milestone);
    Exceptions::assertReported($exception);
})->with([
    'a server error' => [fn (): PromiseInterface => Http::response([], 500), RequestException::class],
    'a malformed file' => [fn (): PromiseInterface => Http::response(['not' => 'milestones']), UnexpectedValueException::class],
    'an unreachable host' => [fn (): Closure => Http::failedConnection(), ConnectionException::class],
]);
