<?php

use Database\Seeders\RolePermissionSeeder;

test('public self-registration is disabled by default', function () {
    $this->get('/register')->assertForbidden();

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertForbidden();

    $this->assertGuest();
});

test('registration screen can be rendered when explicitly enabled', function () {
    config(['auth.allow_self_registration' => true]);

    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register when explicitly enabled', function () {
    config(['auth.allow_self_registration' => true]);

    // The registration controller assigns the 'learner' role, so the roles
    // table must be seeded first (RefreshDatabase does not run seeders).
    $this->seed(RolePermissionSeeder::class);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});
