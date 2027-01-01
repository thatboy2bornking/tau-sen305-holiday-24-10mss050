<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\MyPostController;
use App\Http\Controllers\Api\V1\PostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Routes in this file are loaded automatically with the "/api" prefix and
| the "api" middleware group. The original Session 1 health endpoint is
| kept unchanged. Version 1 of the REST API lives under "/api/v1" and uses
| the stateless JWT "api" guard for its protected routes; the browser
| website keeps using its own session-based "web" guard.
|
*/

Route::get('/health', function () {
    return response()->json([
        'application' => config('app.name'),
        'status' => 'ok',
    ]);
})->name('api.health');

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post('/auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:api-register')
        ->name('auth.register');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');

    Route::middleware('auth:api')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    /*
    |--------------------------------------------------------------------------
    | Public categories and published posts
    |--------------------------------------------------------------------------
    */

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');

    // The required public detail endpoint is ID-based. The separate
    // "/posts/slug/{slug}" alias keeps older slug-based clients working
    // without making the ID route ambiguous.
    Route::get('/posts/slug/{post:slug}', [PostController::class, 'show'])->name('posts.show.slug');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');

    /*
    |--------------------------------------------------------------------------
    | Authenticated author routes (JWT)
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:api')->group(function () {
        Route::get('/my/posts', [MyPostController::class, 'index'])->name('my.posts.index');
        Route::post('/posts', [MyPostController::class, 'store'])->name('posts.store');
        Route::match(['put', 'patch'], '/posts/{post}', [MyPostController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{post}', [MyPostController::class, 'destroy'])->name('posts.destroy');

        // Comments use the post ID on the required route; the slug alias is
        // an optional backwards-compatible path with its own URL shape.
        Route::post('/posts/slug/{post:slug}/comments', [CommentController::class, 'store'])->name('posts.comments.store.slug');
        Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
            ->whereNumber('post')
            ->name('posts.comments.store');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
            ->whereNumber('comment')
            ->name('comments.destroy');
    });
});
