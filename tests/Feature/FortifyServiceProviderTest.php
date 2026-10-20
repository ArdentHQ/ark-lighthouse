<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

it('limits two factor challenges by the pending login', function () {
    $request = Request::create('/two-factor-challenge', 'POST');
    $request->setLaravelSession(app('session.store'));
    $request->session()->put('login.id', 42);

    $limit = RateLimiter::limiter('two-factor')($request);

    expect($limit->maxAttempts)->toBe(5)
        ->and($limit->key)->toBe(42);
});

it('limits passkey logins by credential and ip', function () {
    $request = Request::create('/passkeys/login', 'POST', ['credential' => ['id' => 'abc']], server: ['REMOTE_ADDR' => '10.0.0.1']);
    $request->setLaravelSession(app('session.store'));

    $limit = RateLimiter::limiter('passkeys')($request);

    expect($limit->maxAttempts)->toBe(10)
        ->and($limit->key)->toBe('abc|10.0.0.1');
});

it('falls back to the session id when no passkey credential is given', function () {
    $request = Request::create('/passkeys/login', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1']);
    $request->setLaravelSession(app('session.store'));

    $limit = RateLimiter::limiter('passkeys')($request);

    expect($limit->key)->toBe($request->session()->getId().'|10.0.0.1');
});
