<?php

namespace Tests\Feature\Api;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthApiTest extends ApiTestCase
{
    public function test_users_can_register_through_the_api_and_receive_a_jwt(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => '  API Writer  ',
            'email' => '  New.Api@Example.com ',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'expires_at',
                    'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', 3600)
            ->assertJsonPath('data.user.name', 'API Writer')
            ->assertJsonPath('data.user.email', 'new.api@example.com')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $user = User::query()->where('email', 'new.api@example.com')->firstOrFail();

        // The stored password is hashed and matches the submitted password.
        $this->assertNotSame('Password123', $user->password);
        $this->assertTrue(Hash::check('Password123', $user->password));

        // The token returned by registration works as a real bearer token.
        $token = $response->json('data.token');
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'new.api@example.com');

        // Registering through the API does not start a browser session.
        $this->assertGuest('web');
    }

    public function test_registration_rejects_missing_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_weak_or_unconfirmed_passwords(): void
    {
        $base = [
            'name' => 'Weak Password User',
            'email' => 'weak@example.com',
        ];

        // Too short and missing numbers.
        $this->postJson('/api/v1/auth/register', $base + [
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        // Letters only.
        $this->postJson('/api/v1/auth/register', $base + [
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        // Confirmation does not match.
        $this->postJson('/api/v1/auth/register', $base + [
            'password' => 'Password123',
            'password_confirmation' => 'Password124',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_and_invalid_emails(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate Email',
            'email' => 'taken@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Invalid Email',
            'email' => 'not-an-email',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/v1/auth/register', [
                'name' => "Rate Limited User {$i}",
                'email' => "ratelimit{$i}@example.com",
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])->assertCreated();
        }

        // The eleventh registration from the same IP inside one minute is
        // rejected before it can create another account.
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Rate Limited User 11',
            'email' => 'ratelimit11@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertTooManyRequests()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseMissing('users', ['email' => 'ratelimit11@example.com']);
    }

    public function test_users_can_login_through_the_api_and_receive_a_jwt(): void
    {
        $user = User::factory()->create([
            'name' => 'API Login User',
            'email' => 'api.login@example.com',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'API.Login@Example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'expires_at',
                    'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', 3600)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'api.login@example.com')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertStringNotContainsString($user->password, $response->getContent());

        $this->withToken($response->json('data.token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        // Logging in through the API does not start a browser session.
        $this->assertGuest('web');
    }

    public function test_login_rejects_invalid_credentials_without_revealing_whether_the_email_exists(): void
    {
        User::factory()->create(['email' => 'known.user@example.com']);

        $wrongPassword = $this->postJson('/api/v1/auth/login', [
            'email' => 'known.user@example.com',
            'password' => 'WrongPassword123',
        ]);

        $unknownEmail = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'WrongPassword123',
        ]);

        $wrongPassword->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid email or password.']);

        $unknownEmail->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid email or password.']);

        // Both failures produce byte-identical bodies, so the response cannot
        // be used to discover which email addresses have accounts.
        $this->assertSame($wrongPassword->getContent(), $unknownEmail->getContent());
        $this->assertGuest('api');
    }

    public function test_login_validation_errors_are_returned_as_json(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => 'Password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['email' => 'throttle.login@example.com']);
        $other = User::factory()->create(['email' => 'other.login@example.com']);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'WrongPassword123',
            ])->assertUnauthorized();
        }

        // Even the correct password is refused while the lockout is active.
        $locked = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $locked->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message']);

        $this->assertStringContainsString('Too many login attempts', $locked->json('message'));

        // The lockout is scoped to the email + IP pair, so another account can
        // still sign in from the same client.
        $this->postJson('/api/v1/auth/login', [
            'email' => $other->email,
            'password' => 'password',
        ])->assertOk();
    }

    public function test_authenticated_user_can_be_retrieved_with_a_valid_bearer_token(): void
    {
        $user = User::factory()->create([
            'name' => 'Bearer User',
            'email' => 'bearer.user@example.com',
        ]);

        $token = $this->loginToken($user);

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'email_verified_at', 'created_at'],
            ])
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Bearer User')
            ->assertJsonPath('data.email', 'bearer.user@example.com')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $this->assertStringNotContainsString($user->password, $response->getContent());
    }

    public function test_protected_routes_reject_requests_without_a_token(): void
    {
        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->create(['post_id' => $post->id]);

        $requests = [
            ['GET', '/api/v1/auth/me', []],
            ['POST', '/api/v1/auth/refresh', []],
            ['POST', '/api/v1/auth/logout', []],
            ['GET', '/api/v1/my/posts', []],
            ['POST', '/api/v1/posts', []],
            ['PUT', '/api/v1/posts/'.$post->id, []],
            ['PATCH', '/api/v1/posts/'.$post->id, []],
            ['DELETE', '/api/v1/posts/'.$post->id, []],
            ['POST', '/api/v1/posts/'.$post->id.'/comments', ['body' => 'No token comment.']],
            ['DELETE', '/api/v1/comments/'.$comment->id, []],
        ];

        foreach ($requests as [$method, $uri, $payload]) {
            $this->json($method, $uri, $payload)
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Unauthenticated.']);
        }

        // Even without an Accept: application/json header, API routes answer
        // with JSON instead of redirecting to the website login page.
        $this->get('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_protected_routes_reject_invalid_tokens(): void
    {
        $user = User::factory()->create();
        $validToken = $this->loginToken($user);
        $tamperedToken = substr($validToken, 0, -2).'xx';

        foreach (['not-a-real-token', $tamperedToken, 'a.b.c'] as $invalidToken) {
            $this->withToken($invalidToken)
                ->getJson('/api/v1/auth/me')
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Unauthenticated.']);

            $this->withToken($invalidToken)
                ->postJson('/api/v1/auth/refresh')
                ->assertUnauthorized();
        }

        // A token signed with the real secret is still required for writes.
        $this->withToken($invalidToken)
            ->postJson('/api/v1/posts', [
                'title' => 'Should Not Be Created',
                'category_id' => $user->id,
                'body' => 'This payload is long enough but must never be stored.',
                'status' => 'draft',
            ])->assertUnauthorized();

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_expired_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $now = now()->timestamp;

        // A genuinely signed token whose exp/iat/nbf claims are in the past.
        $expiredToken = JWTAuth::getJWTProvider()->encode([
            'iss' => config('app.url'),
            'iat' => $now - 7200,
            'exp' => $now - 3600,
            'nbf' => $now - 7200,
            'sub' => $user->id,
            'jti' => (string) Str::uuid(),
        ]);

        $this->assertCount(3, explode('.', $expiredToken));

        $this->withToken($expiredToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->withToken($expiredToken)
            ->postJson('/api/v1/auth/refresh')
            ->assertUnauthorized();

        $this->withToken($expiredToken)
            ->postJson('/api/v1/posts', [
                'title' => 'Expired Token Post',
                'category_id' => 1,
                'body' => 'This payload is long enough but the token has expired.',
                'status' => 'draft',
            ])->assertUnauthorized();

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_token_can_be_refreshed_and_the_previous_token_is_invalidated(): void
    {
        $user = User::factory()->create(['email' => 'refresh.user@example.com']);
        $originalToken = $this->loginToken($user);

        $response = $this->withToken($originalToken)->postJson('/api/v1/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'expires_at',
                    'user' => ['id', 'name', 'email'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', 3600)
            ->assertJsonPath('data.user.id', $user->id);

        $newToken = $response->json('data.token');

        $this->assertIsString($newToken);
        $this->assertNotSame($originalToken, $newToken);

        // The replacement token authenticates requests...
        $this->withToken($newToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        // ...while the refreshed (blacklisted) token no longer does.
        $this->withToken($originalToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->withToken($originalToken)
            ->postJson('/api/v1/auth/refresh')
            ->assertUnauthorized();
    }

    public function test_refresh_requires_a_valid_token(): void
    {
        $this->postJson('/api/v1/auth/refresh')->assertUnauthorized();

        $this->withToken('definitely.not.valid')
            ->postJson('/api/v1/auth/refresh')
            ->assertUnauthorized();
    }

    public function test_logout_invalidates_only_the_current_token(): void
    {
        $user = User::factory()->create(['email' => 'logout.user@example.com']);

        $firstToken = $this->loginToken($user);
        $secondToken = $this->loginToken($user);

        $this->withToken($firstToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertExactJson(['message' => 'You have been logged out.']);

        // The token that was logged out is now rejected everywhere.
        $this->withToken($firstToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->withToken($firstToken)
            ->postJson('/api/v1/auth/logout')
            ->assertUnauthorized();

        // A separate token issued to the same user stays valid until it is
        // itself refreshed or logged out.
        $this->withToken($secondToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_a_browser_session_does_not_grant_access_to_jwt_protected_routes(): void
    {
        $user = User::factory()->create(['email' => 'session.user@example.com']);

        // The website session authenticates the browser...
        $this->actingAs($user, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard');

        // ...but it is not accepted as a substitute for a JWT on the API.
        $this->actingAs($user, 'web')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/my/posts')
            ->assertUnauthorized();
    }

    public function test_a_jwt_login_does_not_start_a_browser_session(): void
    {
        $user = User::factory()->create(['email' => 'token.only@example.com']);

        $token = $this->loginToken($user);

        // No session was started for the web guard...
        $this->assertGuest('web');
        $this->get('/dashboard')->assertRedirect('/login');

        // ...while the token itself authenticates API requests.
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertGuest('web');
    }
}
