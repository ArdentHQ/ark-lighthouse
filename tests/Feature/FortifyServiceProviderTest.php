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
