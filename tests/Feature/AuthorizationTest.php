<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->withoutVite();

    $this->owner = User::factory()->create();
    $this->otherAuthor = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->post = Post::factory()->published()->create(['user_id' => $this->owner->id]);
});

it('lets an author update and delete their own post', function () {
    $this->actingAs($this->owner)
        ->get(route('posts.edit', $this->post))
        ->assertOk();

    $this->actingAs($this->owner)
        ->delete(route('posts.destroy', $this->post))
        ->assertRedirect(route('posts.index'));

    $this->assertDatabaseMissing('posts', ['id' => $this->post->id]);
});

it('forbids an author from changing the post of another author', function () {
    $this->actingAs($this->otherAuthor)
        ->get(route('posts.edit', $this->post))
        ->assertForbidden();

    $this->actingAs($this->otherAuthor)
        ->delete(route('posts.destroy', $this->post))
        ->assertForbidden();

    $this->actingAs($this->otherAuthor)
        ->patch(route('posts.publication', $this->post))
        ->assertForbidden();

    $this->assertDatabaseHas('posts', ['id' => $this->post->id]);
});

it('lets an administrator manage every post', function () {
    $this->actingAs($this->admin)
        ->get(route('posts.edit', $this->post))
        ->assertOk();

    $this->actingAs($this->admin)
        ->patch(route('posts.publication', $this->post))
        ->assertRedirect(route('posts.show', $this->post));
});

it('hides drafts from visitors and other authors on the list', function () {
    $ownerDraft = Post::factory()->create([
        'title' => 'Brouillon du proprietaire',
        'user_id' => $this->owner->id,
    ]);
    $otherDraft = Post::factory()->create([
        'title' => 'Brouillon dun autre',
        'user_id' => $this->otherAuthor->id,
    ]);
    $published = Post::factory()->published()->create([
        'title' => 'Article public',
        'user_id' => $this->otherAuthor->id,
    ]);

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertSee($published->title)
        ->assertDontSee($ownerDraft->title)
        ->assertDontSee($otherDraft->title);

    $this->actingAs($this->owner)
        ->get(route('posts.index'))
        ->assertOk()
        ->assertSee($ownerDraft->title)
        ->assertSee($published->title)
        ->assertDontSee($otherDraft->title);

    $this->actingAs($this->admin)
        ->get(route('posts.index'))
        ->assertOk()
        ->assertSee($ownerDraft->title)
        ->assertSee($otherDraft->title)
        ->assertSee($published->title);
});

it('applies the view policy to drafts and published posts', function () {
    $draft = Post::factory()->create([
        'title' => 'Brouillon prive',
        'user_id' => $this->owner->id,
    ]);

    $this->get(route('posts.show', $this->post))->assertOk();

    $this->get(route('posts.show', $draft))->assertForbidden();

    $this->actingAs($this->otherAuthor)
        ->get(route('posts.show', $draft))
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('posts.show', $draft))
        ->assertOk()
        ->assertSee($draft->title);

    $this->actingAs($this->admin)
        ->get(route('posts.show', $draft))
        ->assertOk()
        ->assertSee($draft->title);
});

it('applies the create policy to authenticated users only', function () {
    $this->get(route('posts.create'))->assertRedirect(route('login'));

    $this->actingAs($this->owner)
        ->get(route('posts.create'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('posts.create'))
        ->assertOk();
});

it('reserves the categories and tags admin to administrators', function () {
    expect(Gate::forUser($this->admin)->allows('manage-categories'))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('manage-tags'))->toBeTrue();
    expect(Gate::forUser($this->otherAuthor)->allows('manage-categories'))->toBeFalse();
    expect(Gate::forUser($this->otherAuthor)->allows('manage-tags'))->toBeFalse();

    $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
    $this->get(route('admin.tags.index'))->assertRedirect(route('login'));

    $this->actingAs($this->otherAuthor)
        ->get(route('admin.categories.index'))
        ->assertForbidden();

    $this->actingAs($this->otherAuthor)
        ->get(route('admin.tags.index'))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.tags.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->post(route('admin.tags.store'), [
            'name' => 'Nouveau tag',
            'slug' => 'nouveau-tag',
        ])
        ->assertRedirect(route('admin.tags.index'));

    $this->assertDatabaseHas('tags', ['slug' => 'nouveau-tag']);
});

it('only shows the edit and delete controls to the owner or an administrator', function () {
    $this->actingAs($this->otherAuthor)
        ->get(route('posts.show', $this->post))
        ->assertOk()
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer');

    $this->actingAs($this->owner)
        ->get(route('posts.show', $this->post))
        ->assertOk()
        ->assertSee('Modifier')
        ->assertSee('Supprimer');
});

it('only shows the new post link to authenticated users', function () {
    $this->get(route('posts.index'))
        ->assertOk()
        ->assertDontSee('Nouvel article');

    $this->actingAs($this->owner)
        ->get(route('posts.index'))
        ->assertOk()
        ->assertSee('Nouvel article');
});
