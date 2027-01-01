<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The route is protected by the "auth" middleware.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only the body is accepted; the author and post are always derived from
     * the authenticated user and the route model binding.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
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
            'body.required' => 'Please write a comment before submitting.',
            'body.string' => 'Please write a comment as plain text.',
            'body.min' => 'Your comment is too short. Please write at least :min characters.',
            'body.max' => 'Comments may not be longer than :max characters.',
        ];
    }
}
