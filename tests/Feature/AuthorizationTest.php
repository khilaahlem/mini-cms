<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->withoutVite();

    $this->owner = User::factory()->create();
    $this->otherAuthor = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->post = Post::factory()->create(['user_id' => $this->owner->id]);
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

it('reserves the categories and tags admin to administrators', function () {
    expect(Gate::forUser($this->admin)->allows('manage-categories'))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('manage-tags'))->toBeTrue();
    expect(Gate::forUser($this->otherAuthor)->allows('manage-categories'))->toBeFalse();
    expect(Gate::forUser($this->otherAuthor)->allows('manage-tags'))->toBeFalse();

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

it('still lets everyone read the published blog', function () {
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertSee($this->post->title);

    $this->get(route('posts.show', $this->post))
        ->assertOk()
        ->assertSee($this->post->title);

    $this->get(route('posts.category', $category))->assertOk();
    $this->get(route('posts.tag', $tag))->assertOk();
});
