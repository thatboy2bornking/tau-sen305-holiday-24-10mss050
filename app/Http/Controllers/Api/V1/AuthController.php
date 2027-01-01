<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    /**
     * Register a new user and return a freshly issued JWT.
     *
     * Uses the same validation and input normalisation as the website's
     * registration form, but never starts a browser session.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // The User model's "hashed" cast hashes the password before it is stored.
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $token = Auth::guard('api')->login($user);

        return $this->tokenResponse($token, $user, 201);
    }

    /**
     * Verify credentials and return a JWT, or a generic 401 error.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        // The API guard is stateless: attempt() never touches the session.
        $token = Auth::guard('api')->attempt($request->only('email', 'password'));

        if (! is_string($token)) {
            $request->recordFailure();

            // The same message is returned for an unknown email and for a
            // wrong password, so the endpoint never reveals which emails exist.
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $request->clearAttempts();

        /** @var User $user */
        $user = Auth::guard('api')->user();

        return $this->tokenResponse($token, $user);
    }

    /**
     * Return the authenticated user's safe account details.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user('api'));
    }

    /**
     * Blacklist the current token and issue a replacement token.
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = Auth::guard('api')->refresh();
        } catch (JWTException) {
            return response()->json([
                'message' => 'Token is invalid or has expired.',
            ], 401);
        }

        /** @var User $user */
        $user = Auth::guard('api')->user();

        return $this->tokenResponse($token, $user);
    }

    /**
     * Invalidate (blacklist) the current token so it can no longer be used.
     */
    public function logout(): JsonResponse
    {
        try {
            Auth::guard('api')->logout();
        } catch (JWTException) {
            return response()->json([
                'message' => 'Token is invalid or has expired.',
            ], 401);
        }

        return response()->json([
            'message' => 'You have been logged out.',
        ]);
    }

    /**
     * Build the consistent authentication response payload.
     */
    private function tokenResponse(string $token, User $user, int $status = 200): JsonResponse
    {
        $ttlMinutes = (int) Auth::guard('api')->factory()->getTTL();

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => $ttlMinutes * 60,
                'expires_at' => now()->addMinutes($ttlMinutes)->toIso8601String(),
                'user' => UserResource::make($user)->resolve(),
            ],
        ], $status);
    }
}
