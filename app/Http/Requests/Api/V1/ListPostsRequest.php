<?php

namespace App\Http\Requests\Api\V1;

/**
 * Validates the public post listing query: pagination plus optional search
 * and category filters.
 */
class ListPostsRequest extends PaginationRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category' => ['sometimes', 'nullable', 'string', 'max:255'],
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
            'search.string' => 'The search term must be text.',
            'search.max' => 'The search term may not be longer than :max characters.',
            'category.string' => 'The category filter must be a category slug.',
            'category.max' => 'The category filter may not be longer than :max characters.',
        ]);
    }

    /**
     * The trimmed search term, or an empty string when none was supplied.
     */
    public function searchTerm(): string
    {
        $search = $this->validated('search');

        return is_string($search) ? trim($search) : '';
    }

    /**
     * The trimmed category slug filter, or an empty string when none was supplied.
     */
    public function categorySlug(): string
    {
        $category = $this->validated('category');

        return is_string($category) ? trim($category) : '';
    }
}
