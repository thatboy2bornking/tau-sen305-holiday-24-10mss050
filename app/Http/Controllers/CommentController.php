<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Store a comment on a published post as the signed-in user.
     */
    public function store(StoreCommentRequest $request, Post $post): RedirectResponse
    {
        // Comments are only accepted on posts that are publicly visible.
        abort_unless($post->isPublished(), 404);

        $validated = $request->validated();

        // The post comes from the route binding and the author from the
        // authenticated session, so neither can be spoofed by the request.
        $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('posts.show', $post->slug)
            ->withFragment('comments')
            ->with('status', 'Your comment has been posted.');
    }

    /**
     * Delete a comment owned by the signed-in user.
     */
    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $post = $comment->post;

        // Send the browser back to the refreshed comment list (or the article
        // listing if the post is no longer public).
        $redirect = ($post !== null && $post->isPublished())
            ? redirect()->route('posts.show', $post->slug)->withFragment('comments')
            : redirect()->route('posts.index');

        $user = $request->user();

        // CommentPolicy allows only the comment's author to delete it. A
        // non-owner is sent back with an error flash and nothing is removed.
        if ($user === null || $user->cannot('delete', $comment)) {
            return $redirect->with('error', 'You can only delete your own comments.');
        }

        $comment->delete();

        return $redirect->with('status', 'Your comment has been deleted.');
    }
}
