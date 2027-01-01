<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Number of published posts shown per page on the homepage.
     */
    private const PER_PAGE = 6;

    /**
     * Display the public homepage with paginated published posts,
     * featured categories and live platform statistics.
     */
    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->latest('published_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $featuredPost = $posts->first();

        $categories = Category::query()
            ->withCount([
                'posts as published_posts_count' => fn (Builder $query) => $query->published(),
            ])
            ->orderByDesc('published_posts_count')
            ->orderBy('name')
            ->take(6)
            ->get();

        $stats = [
            'posts' => Post::query()->published()->count(),
            'categories' => Category::query()->count(),
            'authors' => User::query()
                ->whereHas('posts', fn (Builder $query) => $query->published())
                ->count(),
        ];

        return view('home', compact('posts', 'featuredPost', 'categories', 'stats'));
    }
}
