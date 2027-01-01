<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\StorePostRequest as BaseStorePostRequest;

/**
 * Validates a post created through the API.
 *
 * Inherits the website's post rules and adds an optional publication date
 * so API authors can back-date or schedule a published post.
 */
class StorePostRequest extends BaseStorePostRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'published_at' => ['nullable', 'date'],
        ]);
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
