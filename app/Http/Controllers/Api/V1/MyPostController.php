<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PaginationRequest;
use App\Http\Requests\Api\V1\StorePostRequest;
use App\Http\Requests\Api\V1\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class MyPostController extends Controller
{
    /**
     * List only the posts owned by the authenticated API user.
     *
     * Drafts and scheduled posts are included for their own author, but no
     * other user's posts are ever returned.
     */
    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        $posts = $request->user('api')
            ->posts()
            ->with(['user', 'category'])
            ->withCount('comments')
            ->latest('updated_at')
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return PostSummaryResource::collection($posts);
    }

    /**
     * Create a new post owned by the authenticated API user.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $status = PostStatus::from($validated['status']);

        $publishedAt = null;

        if ($status === PostStatus::Published) {
            // An explicit date may back-date or schedule the post (a future
            // date keeps it private until that moment); otherwise it is
            // published now, exactly like the website.
            $publishedAt = filled($validated['published_at'] ?? null)
                ? Carbon::parse($validated['published_at'])
                : now();
        }

        // The author comes from the authenticated JWT user, never from the
        // request, and the slug is generated on the server.
        $post = $request->user('api')->posts()->create([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'slug' => Post::uniqueSlug($validated['title']),
            'body' => $validated['body'],
            'status' => $status,
            'published_at' => $publishedAt,
        ]);

        $post->load(['user', 'category'])->loadCount('comments');

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    /**
     * Update a post owned by the authenticated API user.
     */
    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        // Redundant with UpdatePostRequest::authorize() on purpose: the
        // controller re-checks the policy so ownership can never be skipped.
        Gate::forUser($request->user('api'))->authorize('update', $post);

        $validated = $request->validated();

        $attributes = [];

        if (array_key_exists('title', $validated)) {
            $attributes['title'] = $validated['title'];

            // Refresh the slug only when the title actually changes, ignoring
            // this post's own row so unchanged titles keep their address.
            if ($post->title !== $validated['title']) {
                $attributes['slug'] = Post::uniqueSlug($validated['title'], $post->id);
            }
        }

        if (array_key_exists('category_id', $validated)) {
            $attributes['category_id'] = $validated['category_id'];
        }

        if (array_key_exists('body', $validated)) {
            $attributes['body'] = $validated['body'];
        }

        $statusChanged = array_key_exists('status', $validated);
        $publishedAtProvided = array_key_exists('published_at', $validated);
        $status = $statusChanged ? PostStatus::from($validated['status']) : $post->status;

        if ($statusChanged) {
            $attributes['status'] = $status;
        }

        if ($status === PostStatus::Draft) {
            // Drafts are never scheduled, so the date is always cleared.
            $attributes['published_at'] = null;
        } elseif ($publishedAtProvided && filled($validated['published_at'] ?? null)) {
            // An explicit date lets the author back-date or schedule a post.
            $attributes['published_at'] = Carbon::parse($validated['published_at']);
        } elseif ($post->status !== PostStatus::Published || $post->published_at === null) {
            // First time this post becomes published: record the moment.
            $attributes['published_at'] = now();
        }

        // Only the explicit attributes above are updated, so the original
        // author (user_id) can never be changed through the API.
        $post->fill($attributes)->save();

        $post->load(['user', 'category'])->loadCount('comments');

        return new PostResource($post);
    }

    /**
     * Delete a post owned by the authenticated API user.
     */
    public function destroy(Request $request, Post $post): Response
    {
        Gate::forUser($request->user('api'))->authorize('delete', $post);

        // Related comments are removed by the foreign key's ON DELETE CASCADE.
        $post->delete();

        return response()->noContent();
    }
}
