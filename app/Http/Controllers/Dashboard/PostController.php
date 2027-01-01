<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Number of posts shown per page in the author's post list.
     */
    private const PER_PAGE = 8;

    /**
     * Display only the posts owned by the signed-in user.
     */
    public function index(Request $request): View
    {
        $posts = $request->user()
            ->posts()
            ->with('category')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('dashboard.posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new post.
     */
    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();

        return view('dashboard.posts.create', compact('categories'));
    }

    /**
     * Store a new post owned by the signed-in user.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $status = PostStatus::from($validated['status']);

        // The author comes from the authenticated session, never from the
        // request, and the slug is generated on the server.
        $request->user()->posts()->create([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'slug' => Post::uniqueSlug($validated['title']),
            'body' => $validated['body'],
            'status' => $status,
            'published_at' => $status === PostStatus::Published ? now() : null,
        ]);

        return redirect()
            ->route('dashboard.posts.index')
            ->with('status', 'Your post has been created successfully.');
    }

    /**
     * Show the form for editing a post owned by the signed-in user.
     */
    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);

        $categories = Category::query()->orderBy('name')->get();

        return view('dashboard.posts.edit', compact('post', 'categories'));
    }

    /**
     * Update a post owned by the signed-in user.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $validated = $request->validated();
        $status = PostStatus::from($validated['status']);

        $attributes = [
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'status' => $status,
        ];

        // Refresh the slug only when the title actually changes, ignoring the
        // post's own row so unchanged titles keep their existing address.
        if ($post->title !== $validated['title']) {
            $attributes['slug'] = Post::uniqueSlug($validated['title'], $post->id);
        }

        if ($status === PostStatus::Published) {
            // Keep the original publication date if the post was already
            // published; otherwise record the moment it is first published.
            $attributes['published_at'] = $post->status === PostStatus::Published && $post->published_at !== null
                ? $post->published_at
                : now();
        } else {
            $attributes['published_at'] = null;
        }

        // Only the explicit attributes above are updated, so the original
        // owner (user_id) can never be changed through the edit form.
        $post->fill($attributes)->save();

        return redirect()
            ->route('dashboard.posts.index')
            ->with('status', 'Your post has been updated successfully.');
    }

    /**
     * Delete a post owned by the signed-in user.
     *
     * Related comments are removed by the database foreign key's ON DELETE
     * CASCADE rule.
     */
    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return redirect()
            ->route('dashboard.posts.index')
            ->with('status', 'Your post has been deleted successfully.');
    }
}
