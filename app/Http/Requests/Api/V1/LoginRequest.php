<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LoginRequest extends FormRequest
{
    /**
     * The maximum number of failed attempts allowed before throttling.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * How long a failed attempt counts towards the limit, in seconds.
     */
    private const DECAY_SECONDS = 60;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the email address before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        $this->merge([
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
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
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your password.',
        ];
    }

    /**
     * Abort with a 429 response when this email + IP pair has failed too often.
     *
     * @throws HttpException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        abort(429, "Too many login attempts. Please try again in {$seconds} seconds.", [
            'Retry-After' => (string) $seconds,
        ]);
    }

    /**
     * Record a failed credential attempt.
     */
    public function recordFailure(): void
    {
        RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
    }

    /**
     * Clear the failed attempts after a successful login.
     */
    public function clearAttempts(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Get the rate limiting key for the request (failed credentials only).
     */
    protected function throttleKey(): string
    {
        return 'api-login:'.Str::transliterate(Str::lower((string) $this->input('email')).'|'.$this->ip());
    }
}
