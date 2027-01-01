<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Number of published posts shown per page on a category page.
     */
    private const PER_PAGE = 6;

    /**
     * Display all categories with the number of published posts in each.
     */
    public function index(): View
    {
        $categories = Category::query()
            ->withCount([
                'posts as published_posts_count' => fn (Builder $query) => $query->published(),
            ])
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories'));
    }

    /**
     * Display the published posts that belong to a single category.
     */
    public function show(Category $category): View
    {
        $posts = $category->posts()
            ->published()
            ->with(['user', 'category'])
            ->latest('published_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('categories.show', compact('category', 'posts'));
    }
}
