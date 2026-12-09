<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TagController extends Controller
{
    /**
     * Display a list of tags with their published post count.
     */
    public function index(): AnonymousResourceCollection
    {
        $tags = Tag::query()
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->orderBy('name')
            ->paginate(10);

        return TagResource::collection($tags);
    }

    /**
     * Display a single tag and its published posts.
     */
    public function show(Tag $tag): TagResource
    {
        $tag->loadCount(['posts' => fn (Builder $query) => $query->published()]);
        $tag->load([
            'posts' => fn ($query) => $query
                ->published()
                ->with('user', 'category', 'tags')
                ->latest('published_at'),
        ]);

        return new TagResource($tag);
    }
}
