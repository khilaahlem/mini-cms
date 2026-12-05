<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    /**
     * Display a paginated list of the posts visible to the caller.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'category' => ['sometimes', 'string', 'max:255'],
            'tag' => ['sometimes', 'string', 'max:255'],
        ]);

        $posts = Post::query()
            ->visibleTo($request->user())
            ->when(
                $validated['category'] ?? null,
                fn ($query, string $slug) => $query->whereHas(
                    'category',
                    fn ($category) => $category->where('slug', $slug),
                ),
            )
            ->when(
                $validated['tag'] ?? null,
                fn ($query, string $slug) => $query->whereHas(
                    'tags',
                    fn ($tag) => $tag->where('slug', $slug),
                ),
            )
            ->with('user', 'category', 'tags')
            ->latest('published_at')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 10);

        return PostResource::collection($posts);
    }

    /**
     * Display a single post.
     */
    public function show(Post $post): PostResource
    {
        Gate::authorize('view', $post);

        $post->load('user', 'category', 'tags');

        return new PostResource($post);
    }

    /**
     * Store a newly created post for the authenticated author.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        Gate::authorize('create', Post::class);

        $validated = $request->validated();
        $validated['is_published'] = $request->boolean('is_published');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        $post = Post::create(array_merge(
            Arr::except($validated, ['tags']),
            ['user_id' => $request->user()->id],
        ));
        $post->tags()->sync($validated['tags'] ?? []);
        $post->load('user', 'category', 'tags');

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    /**
     * Update the given post.
     */
    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        Gate::authorize('update', $post);

        $validated = $request->validated();
        $validated['is_published'] = $request->boolean('is_published');
        $validated['published_at'] = $validated['is_published'] ? ($post->published_at ?? now()) : null;

        $post->update(Arr::except($validated, ['tags']));
        $post->tags()->sync($validated['tags'] ?? []);
        $post->load('user', 'category', 'tags');

        return new PostResource($post);
    }

    /**
     * Delete the given post.
     */
    public function destroy(Post $post): JsonResponse
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return response()->json(['message' => 'Article supprimé.']);
    }
}
