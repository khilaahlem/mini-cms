<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
        ]);

        $posts = Post::query()
            ->visibleTo($request->user())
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
}
