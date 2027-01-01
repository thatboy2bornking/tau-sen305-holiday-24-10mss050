<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PaginationRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

class CategoryController extends Controller
{
    /**
     * List every category with its number of published posts.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount([
                'posts as published_posts_count' => fn (Builder $query) => $query->published(),
            ])
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Show one category together with its paginated published posts.
     *
     * Drafts and future-scheduled posts are never included in the count or
     * in the listing.
     */
    public function show(PaginationRequest $request, Category $category): CategoryResource
    {
        $category->loadCount([
            'posts as published_posts_count' => fn (Builder $query) => $query->published(),
        ]);

        $posts = $category->posts()
            ->published()
            ->with(['user', 'category'])
            ->withCount('comments')
            ->latest('published_at')
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        // Expose the page of posts inside the category resource while keeping
        // the pagination meta and links at the top level, matching the shape
        // of Laravel's paginated resource responses.
        $category->setRelation('posts', $posts->getCollection());

        $paginated = $posts->toArray();

        return (new CategoryResource($category))->additional([
            'meta' => Arr::except($paginated, [
                'data',
                'first_page_url',
                'last_page_url',
                'prev_page_url',
                'next_page_url',
            ]),
            'links' => [
                'first' => $paginated['first_page_url'] ?? null,
                'last' => $paginated['last_page_url'] ?? null,
                'prev' => $paginated['prev_page_url'] ?? null,
                'next' => $paginated['next_page_url'] ?? null,
            ],
        ]);
    }
}
