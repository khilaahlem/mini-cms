<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->owner = User::factory()->create(['email' => 'auteur@example.com']);
    $this->otherAuthor = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->category = Category::factory()->create();
    $this->tag = Tag::factory()->create();

    $this->post = Post::factory()->published()->create([
        'title' => 'Article existant',
        'slug' => 'article-existant',
        'user_id' => $this->owner->id,
        'category_id' => $this->category->id,
    ]);
    $this->post->tags()->sync([$this->tag->id]);

    $this->payload = [
        'title' => 'Article cree par API',
        'slug' => 'article-cree-par-api',
        'excerpt' => 'Un extrait.',
        'body' => 'Un contenu suffisamment long pour passer la validation.',
        'is_published' => true,
        'category_id' => $this->category->id,
        'tags' => [$this->tag->id],
    ];
});

it('issues a Sanctum token at login', function () {
    $response = $this->postJson('/api/login', [
        'email' => 'auteur@example.com',
        'password' => 'password',
        'device_name' => 'postman',
    ])
        ->assertOk()
        ->assertJsonStructure([
            'message',
            'token',
            'token_type',
            'user' => ['id', 'name', 'email', 'role'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'auteur@example.com');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();

    $this->withToken($response->json('token'))
        ->postJson('/api/posts', $this->payload)
        ->assertCreated()
        ->assertJsonPath('data.author.id', $this->owner->id);
});

it('rejects invalid credentials at login with a 422 response', function () {
    $this->postJson('/api/login', [
        'email' => 'auteur@example.com',
        'password' => 'mauvais-mot-de-passe',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('revokes the token at logout', function () {
    $token = $this->owner->createToken('postman');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Déconnexion réussie.');

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);

    $this->app['auth']->forgetGuards();

    $this->withToken($token->plainTextToken)
        ->postJson('/api/posts', $this->payload)
        ->assertUnauthorized();
});

it('requires a token to create a post', function () {
    $this->postJson('/api/posts', $this->payload)
        ->assertUnauthorized()
        ->assertJsonStructure(['message']);
});

it('creates a post for the authenticated author', function () {
    Sanctum::actingAs($this->owner);

    $this->postJson('/api/posts', $this->payload)
        ->assertCreated()
        ->assertJsonPath('data.title', $this->payload['title'])
        ->assertJsonPath('data.author.id', $this->owner->id)
        ->assertJsonPath('data.tags.0.id', $this->tag->id);

    $this->assertDatabaseHas('posts', [
        'slug' => 'article-cree-par-api',
        'user_id' => $this->owner->id,
    ]);
});

it('returns a 422 JSON response for an invalid post', function () {
    Sanctum::actingAs($this->owner);

    $this->postJson('/api/posts', [
        'title' => '',
        'slug' => 'pas bon',
        'body' => 'court',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'slug', 'body']);
});

it('lets an author update their own post', function () {
    Sanctum::actingAs($this->owner);

    $this->putJson('/api/posts/'.$this->post->id, array_merge($this->payload, [
        'title' => 'Titre modifie',
        'slug' => 'titre-modifie',
    ]))
        ->assertOk()
        ->assertJsonPath('data.title', 'Titre modifie');

    $this->assertDatabaseHas('posts', [
        'id' => $this->post->id,
        'slug' => 'titre-modifie',
    ]);
});

it('forbids an author from updating the post of another author', function () {
    Sanctum::actingAs($this->otherAuthor);

    $this->putJson('/api/posts/'.$this->post->id, $this->payload)
        ->assertForbidden()
        ->assertJsonStructure(['message']);

    $this->assertDatabaseHas('posts', [
        'id' => $this->post->id,
        'slug' => 'article-existant',
    ]);
});

it('lets an administrator update every post', function () {
    Sanctum::actingAs($this->admin);

    $this->putJson('/api/posts/'.$this->post->id, array_merge($this->payload, [
        'title' => 'Modifie par un administrateur',
        'slug' => 'modifie-par-un-administrateur',
    ]))
        ->assertOk()
        ->assertJsonPath('data.title', 'Modifie par un administrateur');
});

it('lets an author delete their own post', function () {
    Sanctum::actingAs($this->owner);

    $this->deleteJson('/api/posts/'.$this->post->id)
        ->assertOk()
        ->assertJsonPath('message', 'Article supprimé.');

    $this->assertDatabaseMissing('posts', ['id' => $this->post->id]);
});

it('forbids an author from deleting the post of another author', function () {
    Sanctum::actingAs($this->otherAuthor);

    $this->deleteJson('/api/posts/'.$this->post->id)
        ->assertForbidden();

    $this->assertDatabaseHas('posts', ['id' => $this->post->id]);
});

it('lets an administrator delete every post', function () {
    Sanctum::actingAs($this->admin);

    $this->deleteJson('/api/posts/'.$this->post->id)
        ->assertOk();

    $this->assertDatabaseMissing('posts', ['id' => $this->post->id]);
});
