<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Display a paginated list of categories with their published post count.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->orderBy('name')
            ->paginate(10);

        return CategoryResource::collection($categories);
    }

    /**
     * Display a single category and its published posts.
     */
    public function show(Category $category): CategoryResource
    {
        $category->loadCount(['posts' => fn (Builder $query) => $query->published()]);
        $category->load([
            'posts' => fn ($query) => $query
                ->published()
                ->with('user', 'category', 'tags')
                ->latest('published_at'),
        ]);

        return new CategoryResource($category);
    }
}
