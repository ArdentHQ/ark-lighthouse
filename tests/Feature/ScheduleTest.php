<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

it('should take a horizon metrics snapshot every five minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains($event->command ?? '', 'horizon:snapshot'));

    expect($event?->expression)->toBe('*/5 * * * *');
});
