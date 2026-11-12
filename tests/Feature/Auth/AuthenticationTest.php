<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('data-password-toggle', false);
    $response->assertSee(route('sso.redirect', 'microsoft'), false);
    $response->assertSee(route('sso.redirect', 'google'), false);
});

test('unconfigured sso provider redirects back to login with message', function () {
    $response = $this->get(route('sso.redirect', 'microsoft'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('sso_error');
});

test('unsupported sso provider returns 404', function () {
    $response = $this->get('/auth/sso/unknown/redirect');

    $response->assertStatus(404);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
