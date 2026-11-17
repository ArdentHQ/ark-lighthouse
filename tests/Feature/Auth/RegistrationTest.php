<?php

it('sends visitors from the register page to the delegate list to claim one', function () {
    $this->get('/register')->assertRedirect('/');
});

it('does not let visitors create an account without claiming a delegate', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
