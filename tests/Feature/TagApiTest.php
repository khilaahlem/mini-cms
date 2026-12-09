<?php

use App\Models\Post;
use App\Models\Tag;

it('lists tags with their published post count', function () {
    $tag = Tag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);

    $post = Post::factory()->published()->create();
    Post::factory()->create(); // brouillon, ne doit pas compter

    $post->tags()->attach([$tag->id]);

    $this->getJson('/api/tags')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure([
            'data' => ['*' => ['id', 'name', 'slug', 'posts_count', 'created_at', 'updated_at']],
        ])
        ->assertJsonPath('data.0.slug', 'laravel')
        ->assertJsonPath('data.0.posts_count', 1)
        ->assertJsonPath('data.1.posts_count', 0);
});

it('filters posts by tag slug', function () {
    $tag = Tag::factory()->create(['slug' => 'laravel']);
    $otherTag = Tag::factory()->create(['slug' => 'vue']);

    $matching = Post::factory()->published()->create(['title' => 'Article Laravel']);
    $other = Post::factory()->published()->create(['title' => 'Article Vue']);

    $matching->tags()->attach($tag);
    $other->tags()->attach($otherTag);

    $this->getJson('/api/posts?tag=laravel')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matching->id)
        ->assertJsonPath('data.0.title', 'Article Laravel');
});

it('returns a JSON 404 for an unknown tag', function () {
    $this->getJson('/api/tags/999999')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
