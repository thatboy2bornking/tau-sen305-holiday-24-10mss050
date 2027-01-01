<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;

/**
 * Full post representation for single-post and author write responses.
 *
 * @mixin Post
 */
class PostResource extends PostSummaryResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'body' => $this->body,
            'reading_time' => $this->readingMinutes(),
            'is_public' => $this->isPublished(),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
        ]);
    }
}
