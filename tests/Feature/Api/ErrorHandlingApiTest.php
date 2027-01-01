<?php

namespace Tests\Feature\Api;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class ErrorHandlingApiTest extends ApiTestCase
{
    public function test_forbidden_api_responses_do_not_expose_debug_traces(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $owner->id]);
        $token = $this->loginToken($intruder);

        $update = $this->withToken($token)
            ->patchJson('/api/v1/posts/'.$post->id, ['title' => 'Hijacked']);

        $update->assertForbidden()
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $delete = $this->withToken($token)->deleteJson('/api/v1/posts/'.$post->id);

        $delete->assertForbidden()
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        foreach ([$update, $delete] as $response) {
            $this->assertStringNotContainsString('trace', $response->getContent());
            $this->assertStringNotContainsString('vendor', $response->getContent());
        }

        // The rejected requests changed nothing.
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'user_id' => $owner->id,
            'title' => $post->title,
        ]);
    }

    public function test_login_lockout_responses_are_clean_json_with_retry_after(): void
    {
        $user = User::factory()->create(['email' => 'locked.api@example.com']);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'WrongPassword123',
            ])->assertUnauthorized();
        }

        $locked = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $locked->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message']);

        $this->assertSame(['message'], array_keys($locked->json()));
        $this->assertStringContainsString('Too many login attempts', $locked->json('message'));
    }

    public function test_general_api_rate_limit_responses_are_clean_json_with_headers(): void
    {
        // Exhaust the general per-IP API allowance (60 per minute).
        for ($i = 1; $i <= 60; $i++) {
            $this->getJson('/api/v1/categories')->assertOk();
        }

        $throttled = $this->getJson('/api/v1/categories');

        $throttled->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertHeader('X-RateLimit-Limit', '60')
            ->assertJsonStructure(['message']);

        $this->assertSame(['message'], array_keys($throttled->json()));
    }

    public function test_unexpected_api_exceptions_return_a_generic_json_500_without_internal_details(): void
    {
        Route::middleware('api')->get('/api/v1/_test/boom', function () {
            throw new RuntimeException('SQLSTATE[HY000] secret internal detail');
        });

        $response = $this->getJson('/api/v1/_test/boom');

        $response->assertInternalServerError()
            ->assertExactJson(['message' => 'Server Error.']);

        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString('secret internal detail', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
    }

    public function test_unsupported_api_methods_return_a_clean_json_405(): void
    {
        $response = $this->postJson('/api/v1/posts/1', []);

        $response->assertStatus(405)
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');
    }
}
