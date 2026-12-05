<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the login page to a guest', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Connexion');
});

it('creates authors by default and admins with the factory state', function () {
    $author = User::factory()->create();
    $admin = User::factory()->admin()->create();

    expect($author->role)->toBe('author');
    expect($author->isAdmin())->toBeFalse();
    expect($admin->role)->toBe('admin');
    expect($admin->isAdmin())->toBeTrue();
});

it('logs a user in with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'auteur@example.com',
        'password' => 'mot-de-passe',
    ]);

    $this->post(route('login.store'), [
        'email' => 'auteur@example.com',
        'password' => 'mot-de-passe',
    ])->assertRedirect(route('posts.index'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    User::factory()->create(['email' => 'auteur@example.com']);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'auteur@example.com',
            'password' => 'mauvais-mot-de-passe',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('redirects a guest to the login page before writing', function () {
    $this->get(route('posts.create'))->assertRedirect(route('login'));

    $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
});

it('redirects an authenticated user away from the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

it('logs the user out and invalidates the session', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});
