<?php

use Database\Seeders\DatabaseSeeder;

it('seeds the developer users', function () {
    fakeBlockRate();

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('users', ['email' => 'user@example.com']);
});
