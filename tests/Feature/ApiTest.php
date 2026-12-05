<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Auteur du blog']);
    $this->category = Category::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $this->tag = Tag::factory()->create(['name' => 'API', 'slug' => 'api']);

    $this->published = Post::factory()->published()->create([
        'title' => 'Article publie',
        'user_id' => $this->owner->id,
        'category_id' => $this->category->id,
    ]);
    $this->published->tags()->sync([$this->tag->id]);

    $this->draft = Post::factory()->create([
        'title' => 'Brouillon prive',
        'user_id' => $this->owner->id,
        'category_id' => $this->category->id,
    ]);
});

it('returns a paginated collection of published posts', function () {
    $this->getJson('/api/posts')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [[
                'id',
                'title',
                'slug',
                'excerpt',
                'body',
                'is_published',
                'published_at',
                'created_at',
                'updated_at',
                'author',
                'category',
                'tags',
            ]],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
        ])
        ->assertJsonPath('data.0.title', 'Article publie')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonMissing(['title' => 'Brouillon prive']);
});

it('returns a single post with its relations and ISO 8601 dates', function () {
    $response = $this->getJson('/api/posts/'.$this->published->id)
        ->assertOk()
        ->assertJsonPath('data.title', 'Article publie')
        ->assertJsonPath('data.author.name', 'Auteur du blog')
        ->assertJsonPath('data.category.name', 'Laravel')
        ->assertJsonPath('data.tags.0.name', 'API');

    expect($response->json('data.published_at'))
        ->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/');
});

it('returns a 403 JSON response for a draft', function () {
    $this->getJson('/api/posts/'.$this->draft->id)
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});

it('returns a 404 JSON response for an unknown post', function () {
    $this->getJson('/api/posts/999999')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('returns a 422 JSON response for an invalid per_page', function () {
    $this->getJson('/api/posts?per_page=abc')
        ->assertStatus(422)
        ->assertJsonValidationErrors('per_page');
});

it('returns the paginated list of categories', function () {
    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [[
                'id',
                'name',
                'slug',
                'posts_count',
                'created_at',
                'updated_at',
            ]],
            'links',
            'meta',
        ])
        ->assertJsonPath('data.0.slug', 'laravel')
        ->assertJsonPath('data.0.posts_count', 1);
});

it('returns a category with its published posts', function () {
    $this->getJson('/api/categories/'.$this->category->id)
        ->assertOk()
        ->assertJsonPath('data.name', 'Laravel')
        ->assertJsonCount(1, 'data.posts')
        ->assertJsonPath('data.posts.0.title', 'Article publie');
});

it('returns a 404 JSON response for an unknown category', function () {
    $this->getJson('/api/categories/999999')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('ignores the Accept header for the JSON API prefix', function () {
    $this->get('/api/posts')
        ->assertOk()
        ->assertHeader('content-type', 'application/json');
});

it('filters the posts by category slug', function () {
    $otherCategory = Category::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $phpPost = Post::factory()->published()->create([
        'title' => 'Article PHP',
        'user_id' => $this->owner->id,
        'category_id' => $otherCategory->id,
    ]);

    $this->getJson('/api/posts?category=laravel')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Article publie')
        ->assertJsonMissing(['title' => $phpPost->title]);
});

it('filters the posts by tag slug', function () {
    $otherTag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $taggedPost = Post::factory()->published()->create([
        'title' => 'Article avec le tag PHP',
        'user_id' => $this->owner->id,
    ]);
    $taggedPost->tags()->sync([$otherTag->id]);

    $this->getJson('/api/posts?tag=api')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Article publie')
        ->assertJsonMissing(['title' => $taggedPost->title]);
});

it('combines the category and tag filters', function () {
    $phpCategory = Category::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $phpTag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $matching = Post::factory()->published()->create([
        'title' => 'Article PHP filtre',
        'user_id' => $this->owner->id,
        'category_id' => $phpCategory->id,
    ]);
    $matching->tags()->sync([$phpTag->id]);
    $mismatch = Post::factory()->published()->create([
        'title' => 'Article PHP sans tag',
        'user_id' => $this->owner->id,
        'category_id' => $phpCategory->id,
    ]);

    $this->getJson('/api/posts?category=php&tag=php')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Article PHP filtre')
        ->assertJsonMissing(['title' => $mismatch->title]);
});

it('returns an empty collection for an unknown category filter', function () {
    $this->getJson('/api/posts?category=inconnue')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0);
});
