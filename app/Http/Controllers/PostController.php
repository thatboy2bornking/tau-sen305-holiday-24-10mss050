<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Number of published posts shown per page.
     */
    private const PER_PAGE = 6;

    /**
     * Display published posts with optional search and category filtering.
     */
    public function index(Request $request): View
    {
        $searchInput = $request->query('search');
        $categoryInput = $request->query('category');

        $search = is_string($searchInput) ? trim($searchInput) : '';
        $categorySlug = is_string($categoryInput) ? trim($categoryInput) : '';

        $categories = Category::query()->orderBy('name')->get();
        $activeCategory = $categorySlug !== '' ? $categories->firstWhere('slug', $categorySlug) : null;

        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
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
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('posts.index', compact(
            'posts',
            'categories',
            'search',
            'categorySlug',
            'activeCategory',
        ));
    }

    /**
     * Display a single published post with its comments and related reading.
     */
    public function show(Post $post): View
    {
        // Drafts and scheduled posts must never be reachable through the
        // public route, even when the visitor knows the slug.
        abort_unless($post->isPublished(), 404);

        $post->load([
            'user',
            'category',
            'comments' => fn ($query) => $query->with('user')->oldest('id'),
        ]);

        $relatedPosts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->where('category_id', $post->category_id)
            ->whereKeyNot($post->id)
            ->latest('published_at')
            ->latest('id')
            ->take(3)
            ->get();

        return view('posts.show', compact('post', 'relatedPosts'));
    }
}
