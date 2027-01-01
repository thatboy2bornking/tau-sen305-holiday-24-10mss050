<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListPostsRequest;
use App\Http\Resources\PostResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostController extends Controller
{
    /**
     * List published posts with optional search and category filtering.
     */
    public function index(ListPostsRequest $request): AnonymousResourceCollection
    {
        $search = $request->searchTerm();
        $categorySlug = $request->categorySlug();

        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->withCount('comments')
            ->when($search !== '', function (Builder $query) use ($search): void {
                // Escape LIKE wildcards so "%" and "_" are matched literally.
                $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('body', 'like', $term);
                });
            })
            ->when($categorySlug !== '', function (Builder $query) use ($categorySlug): void {
                $query->whereHas('category', fn (Builder $query) => $query->where('slug', $categorySlug));
            })
            ->latest('published_at')
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return PostSummaryResource::collection($posts);
    }

    /**
     * Show a single published post with its author, category and comments.
     */
    public function show(Post $post): PostResource
    {
        // Drafts, future-scheduled posts and unknown IDs/slugs never leak
        // through the public API, even to their own author.
        abort_unless($post->isPublished(), 404, 'Post not found.');

        $post->load([
            'user',
            'category',
            'comments' => fn ($query) => $query->with('user')->oldest('id'),
        ])->loadCount('comments');

        return new PostResource($post);
    }
}
