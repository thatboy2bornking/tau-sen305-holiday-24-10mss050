<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the shared pagination query parameters for API listings.
 */
class PaginationRequest extends FormRequest
{
    /**
     * Number of items per page when the client does not specify one.
     */
    public const DEFAULT_PER_PAGE = 10;

    /**
     * Upper bound for the per_page parameter so no client can request an
     * unbounded number of rows in a single response.
     */
    public const MAX_PER_PAGE = 50;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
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
            'page.integer' => 'The page must be a whole number.',
            'page.min' => 'The page must be at least 1.',
            'per_page.integer' => 'The per_page value must be a whole number.',
            'per_page.min' => 'The per_page value must be at least 1.',
            'per_page.max' => 'The per_page value may not be greater than '.self::MAX_PER_PAGE.'.',
        ];
    }

    /**
     * The validated page size for this request.
     */
    public function perPage(): int
    {
        return (int) $this->validated('per_page', self::DEFAULT_PER_PAGE);
    }
}
