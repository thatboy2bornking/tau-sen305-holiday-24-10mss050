<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Post;
use App\Policies\CommentPolicy;
use App\Policies\PostPolicy;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);

        // Guests who try to open a protected page are sent to the login form,
        // and signed-in users who visit the login or registration page are
        // sent to their dashboard.
        Authenticate::redirectUsing(
            fn (Request $request) => $request->expectsJson() ? null : route('login')
        );

        RedirectIfAuthenticated::redirectUsing(fn () => route('dashboard'));

        // General API limit: 60 requests per minute, tracked per JWT user
        // when a valid bearer token is present and per IP otherwise.
        RateLimiter::for('api', function (Request $request) {
            $userId = $request->user('api')?->getAuthIdentifier();

            return Limit::perMinute(60)->by($userId !== null ? 'user:'.$userId : 'ip:'.$request->ip());
        });

        // Per-IP ceilings for the public authentication endpoints. Credential
        // failures have their own tighter limit inside the API LoginRequest.
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(20)->by('ip:'.$request->ip()));
        RateLimiter::for('api-register', fn (Request $request) => Limit::perMinute(10)->by('ip:'.$request->ip()));
    }
}
