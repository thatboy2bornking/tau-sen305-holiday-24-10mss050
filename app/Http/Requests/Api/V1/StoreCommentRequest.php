<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\StoreCommentRequest as BaseStoreCommentRequest;
use App\Models\Post;

/**
 * Validates a comment posted through the API.
 *
 * The body rules and messages are inherited unchanged from the website
 * request: body => required|string|min:2|max:1000.
 */
class StoreCommentRequest extends BaseStoreCommentRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $post = $this->route('post');

        // Comments are only accepted on publicly visible posts, so a draft
        // or future-scheduled post returns 404 before any validation runs.
        abort_unless($post instanceof Post && $post->isPublished(), 404, 'Post not found.');

        return $this->user('api') !== null;
    }
}
