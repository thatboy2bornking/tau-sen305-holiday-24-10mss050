<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Compact post representation used in listings and nested relations.
 *
 * The full body and comments are intentionally left out so list responses
 * stay small; use PostResource for a single post.
 *
 * @mixin Post
 */
class PostSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body)) ?? ''), 180),
            'status' => $this->status->value,
            'author' => AuthorResource::make($this->whenLoaded('user')),
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'published_at' => $this->published_at?->toIso8601String(),
            'comments_count' => $this->whenCounted('comments_count'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
