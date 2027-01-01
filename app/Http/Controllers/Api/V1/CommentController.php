<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Store a comment on a published post as the authenticated API user.
     */
    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        // Redundant with StoreCommentRequest::authorize() on purpose: the
        // controller independently refuses drafts and scheduled posts.
        abort_unless($post->isPublished(), 404, 'Post not found.');

        $validated = $request->validated();

        // The post comes from the route binding and the author from the
        // authenticated JWT user, so neither can be spoofed by the request.
        $comment = $post->comments()->create([
            'user_id' => $request->user('api')->id,
            'body' => $validated['body'],
        ]);

        $comment->load('user');

        return (new CommentResource($comment))->response()->setStatusCode(201);
    }

    /**
     * Delete a comment owned by the authenticated API user.
     */
    public function destroy(Request $request, Comment $comment): Response
    {
        // The comment is bound by its numeric id and CommentPolicy allows only
        // its author to delete it. The policy ignores request input, so a
        // forged user_id or any other field cannot bypass the ownership check.
        Gate::forUser($request->user('api'))->authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
