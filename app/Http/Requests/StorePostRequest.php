<?php

namespace App\Http\Requests;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Ownership is assigned from the authenticated user, and the route is
     * already protected by the "auth" middleware.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only these fields are accepted; user_id and slug are never taken from
     * the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'body' => ['required', 'string', 'min:10', 'max:50000'],
            'status' => ['required', 'string', Rule::enum(PostStatus::class)],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a title for your post.',
            'title.max' => 'The title may not be longer than :max characters.',
            'category_id.required' => 'Please choose a category for your post.',
            'category_id.integer' => 'Please choose a valid category.',
            'category_id.exists' => 'The selected category does not exist.',
            'body.required' => 'Please write the body of your post.',
            'body.min' => 'The post body must be at least :min characters long.',
            'body.max' => 'The post body may not be longer than :max characters.',
            'status.required' => 'Please choose whether the post is a draft or published.',
            'status.enum' => 'The status must be either draft or published.',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
        ];
    }
}
