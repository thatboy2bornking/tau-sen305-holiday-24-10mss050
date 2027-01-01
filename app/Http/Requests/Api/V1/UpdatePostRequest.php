<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\PostStatus;
use App\Http\Requests\UpdatePostRequest as BaseUpdatePostRequest;
use App\Models\Post;
use Illuminate\Validation\Rule;

/**
 * Validates a post update made through the API.
 *
 * Authorization runs before validation so editing another author's post
 * always returns 403 rather than a validation error.
 */
class UpdatePostRequest extends BaseUpdatePostRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user('api');
        $post = $this->route('post');

        // PostPolicy::update() compares the authenticated user's id with the
        // post's user_id.
        return $user !== null && $post instanceof Post && $user->can('update', $post);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * PUT replaces the full representation, so every content field is
     * required. PATCH may send only the fields that should change.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:255'],
            'category_id' => [...$presence, 'integer', Rule::exists('categories', 'id')],
            'body' => [...$presence, 'string', 'min:10', 'max:50000'],
            'status' => [...$presence, 'string', Rule::enum(PostStatus::class)],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'published_at.date' => 'The publication date must be a valid date.',
        ]);
    }
}
