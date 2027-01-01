<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the signed-in user's dashboard with live statistics
     * calculated from the database for their own content only.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'total_posts' => $user->posts()->count(),
            'published_posts' => $user->posts()->published()->count(),
            'draft_posts' => $user->posts()->draft()->count(),
            'comments_received' => Comment::query()
                ->whereHas('post', fn (Builder $query) => $query->where('user_id', $user->id))
                ->count(),
        ];

        $recentPosts = $user->posts()
            ->with('category')
            ->latest('updated_at')
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard.index', compact('user', 'stats', 'recentPosts'));
    }
}
