<?php

use Database\Seeders\DatabaseSeeder;

it('seeds the developer users', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('users', ['email' => 'user@example.com']);
});
