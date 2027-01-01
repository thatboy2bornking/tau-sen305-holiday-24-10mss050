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
     * Display the public homepage with the latest published posts,
     * featured categories and live platform statistics.
     */
    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->latest('published_at')
            ->latest('id')
            ->take(6)
            ->get();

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
