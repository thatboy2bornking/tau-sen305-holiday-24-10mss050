<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Reset the stateless JWT guard before every test request.
     *
     * A real HTTP request boots a fresh application, but a Laravel test reuses
     * one application instance. The JWT guard would otherwise keep the user and
     * token from the previous request, so a blacklisted token could still look
     * authenticated. Clearing both makes every request authenticate from its
     * own Authorization header, exactly as it does in production.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $guard = $this->app['auth']->guard('api');
        $guard->forgetUser();
        $guard->unsetToken();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /**
     * Clear any frozen test clock so it never leaks into another test.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Log a user in through the real login endpoint and return the JWT.
     *
     * Tests then send that token as a real "Authorization: Bearer ..." header,
     * so the JWT guard, token parsing and blacklist are all exercised.
     */
    protected function loginToken(User $user, string $password = 'password'): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $response->assertOk();

        $token = $response->json('data.token');

        $this->assertIsString($token);
        $this->assertCount(3, explode('.', $token));

        return $token;
    }

    /**
     * Assert that two ISO-8601 date strings represent the same instant.
     */
    protected function assertSameInstant(Carbon|string $expected, ?string $actual): void
    {
        $this->assertNotNull($actual, 'Expected a date value but received null.');

        $this->assertTrue(
            Carbon::parse($expected)->equalTo(Carbon::parse($actual)),
            "Failed asserting that [{$actual}] matches the expected instant [{$expected}]."
        );
    }
}
