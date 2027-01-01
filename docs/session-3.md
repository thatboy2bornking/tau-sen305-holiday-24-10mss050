# Session 3 — REST API and JWT Authentication: Implementation and Verification Record

- **Course:** TAU-SEN 305 — Advanced Web Application Development
- **Student:** Joel Olubusoro Igbekele
- **Matric number:** `24/10MSS050`
- **Project folder:** `tau-sen305-joel-blog`
- **Application database:** `tau_sen305_joel_blog`
- **Testing database:** `tau_sen305_joel_blog_testing`
- **API base URL (local):** `http://localhost:8000/api/v1`
- **Record date:** 1 January 2027

This record documents the REST API layer as it exists in this project: a stateless JWT-protected API under `/api/v1` built on `php-open-source-saver/jwt-auth`, with public blog reads, authenticated author post management, comments (including owner-only deletion), API resources, rate limiting, a Postman collection, and fresh verification evidence. The API code, tests, and collection were **inherited from the reference template** `tau-sen305-holiday-24-10mss054` (see `README.md` and `docs/session-1.md` for attribution); everything reported in the verification sections below was executed on **this project** and its own databases.

## 1. Environment and tooling

| Component | Verified value |
| --- | --- |
| PHP | 8.4.29 |
| Laravel | 12.78.0 |
| MySQL | 8.4.9 (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) |
| Composer | 2.11.4 |
| PHPUnit | 11.5.58 |
| Laravel Pint | 1.33.0 |
| JWT package | `php-open-source-saver/jwt-auth` **v2.10.0** (`composer.json`: `^2.10`); `tymon/jwt-auth` is **not** used |
| JWT transitive libraries | `lcobucci/jwt` 5.7.2, `namshi/jose` 7.2.3, `symfony/polyfill-php56` 1.20.0 |
| Newman (CLI collection runner) | **6.2.3**, installed in a temporary folder outside the repository |
| Node.js | v26.15.0, used only for temporary verification/capture scripts outside the repository; not required by the application |
| Headless browser | Google Chrome 159 over the DevTools Protocol, for screenshots |
| Postman / Thunder Client | Postman is **not installed**. Thunder Client **3.3.0 is installed** as a VS Code extension (`rangav.vscode-thunder-client`), but genuine Thunder Client captures were not completed; no Postman or Thunder Client screenshot is claimed for this project. |

The application database is `tau_sen305_joel_blog`; the automated-test and live-verification database is `tau_sen305_joel_blog_testing` (set in `phpunit.xml` with `force="true"`). `.env` is project-local and ignored by Git.

## 2. API features present

### 2.1 JWT authentication (`/api/v1/auth`)

- **Register** (`POST /api/v1/auth/register`, public) — same validation/normalisation as website registration, creates the user, returns **201** with a JWT and safe user; never starts a browser session.
- **Login** (`POST /api/v1/auth/login`, public) — returns **200** with a token; wrong password and unknown email both return the identical generic **401** `Invalid email or password.` Five failed attempts for the same email + IP within 60 seconds lock that pair (429 with `Retry-After`); a successful login clears the failures. Route limiter: 20 requests/minute per IP.
- **Current user** (`GET /api/v1/auth/me`, protected) — safe account fields only.
- **Refresh** (`POST /api/v1/auth/refresh`, protected) — returns a new token and blacklists the token used; the old token is rejected immediately (`blacklist_grace_period = 0`).
- **Logout** (`POST /api/v1/auth/logout`, protected) — blacklists the current token.
- Token responses contain `data.token`, `data.token_type` (`bearer`), `data.expires_in` (3600 seconds from the 60-minute TTL), `data.expires_at` (ISO-8601), and `data.user` (`UserResource`). Password hashes and `remember_token` are never returned.
- Registration is rate limited to 10 requests/minute per IP (`throttle:api-register`).

### 2.2 Public API

- **`GET /api/health`** — Session 1 health endpoint, unchanged: `{"application":"TAU-SEN 305 Blog","status":"ok"}`.
- **`GET /api/v1/categories`** — all categories ordered by name with `published_posts_count` counting published posts only.
- **`GET /api/v1/categories/{category:slug}`** — one category by slug (404 for unknown) with its paginated published posts and top-level `meta`/`links`.
- **`GET /api/v1/posts`** — published posts only, newest published first, paginated (default 10, max 50 per page); `search` matches title or body with LIKE wildcards escaped; `category` filters by category slug; both filters combine; drafts and future-scheduled posts never appear.
- **`GET /api/v1/posts/{post}`** — required **ID-based** detail endpoint for published posts: body, reading time, `is_public`, author (`id`, `name` only), category, and comments (oldest first, author names only). Drafts/future posts return **404** `Post not found.`; missing or non-numeric IDs return **404** `Resource not found.` and are never coerced to a numeric prefix.
- **`GET /api/v1/posts/slug/{post:slug}`** — compatibility alias returning the same `PostResource` for published posts.

### 2.3 Protected post management (Bearer JWT, owner only)

- **`GET /api/v1/my/posts`** — only the token owner's posts (drafts, scheduled, published), newest `updated_at` first, paginated.
- **`POST /api/v1/posts`** — creates a post owned by the token owner. Validates `title` (string, max 255), `category_id` (exists), `body` (10–50,000), `status` (`draft`/`published`), and optional `published_at` (date). Unique slug generated server-side. A draft stores `published_at = null`; a published post with no `published_at` is dated now; an explicit date back-dates or schedules. Returns **201**.
- **`PUT/PATCH /api/v1/posts/{post}`** — owner only; PUT requires the four content fields, PATCH accepts only the fields sent. Ownership is authorised before validation, so a non-owner gets **403** even with an invalid payload. Changing the title regenerates a unique slug; keeping it preserves the slug. `user_id` and `slug` are never accepted.
- **`DELETE /api/v1/posts/{post}`** — owner only; returns **204 No Content** with an empty body; comments are removed by the database cascade.

### 2.4 Protected comments (Bearer JWT)

- **`POST /api/v1/posts/{post}/comments`** — required **ID-based** comment creation. JWT required. Published posts only (draft/future/unknown → **404** `Post not found.`, checked before validation, even for the draft's own author). `body` required, 2–1000 characters, whitespace-only rejected. Author comes from the token and post from route binding; `user_id` and `post_id` in the body are ignored. Returns **201** with `CommentResource`.
- **`POST /api/v1/posts/slug/{post:slug}/comments`** — compatibility alias by slug.
- **`DELETE /api/v1/comments/{comment}`** — owner-only comment deletion via `CommentPolicy::delete` (`$user->id === $comment->user_id`). Returns **204 No Content** with an empty body; **401** without a valid JWT; **403** `This action is unauthorized.` for another user's comment (including the post's author) with the comment untouched; **404** `Resource not found.` for a missing/already-deleted/non-numeric comment. Comment editing is not implemented.

### 2.5 Architecture, JSON conventions, and error handling

- API controllers under `App\Http\Controllers\Api\V1`: `AuthController`, `CategoryController`, `PostController`, `MyPostController`, `CommentController`.
- API form requests under `App\Http\Requests\Api\V1`: `LoginRequest`, `PaginationRequest`, `ListPostsRequest`, `StorePostRequest`, `UpdatePostRequest`, `StoreCommentRequest`; post and comment requests extend the website requests so rules stay consistent, and ownership checks run before validation.
- API resources under `App\Http\Resources`: `UserResource`, `AuthorResource`, `CategoryResource`, `PostSummaryResource`, `PostResource` (extends summary), `CommentResource`.
- Responses wrap resources in `data`; list responses add paginator `meta` and `links`. Status codes used: 200, 201, 204, 401, 403, 404, 405, 422, 429, and generic 500.
- `bootstrap/app.php` renders every `api/*` exception as JSON even without an `Accept: application/json` header. HTTP exceptions return short `{"message": "..."}` bodies with their original status and headers; API 404s are normalised to `Post not found.` (non-public posts) or `Resource not found.` (other 404s); unexpected exceptions return `{"message": "Server Error."}` with status 500. Stack traces, exception classes, SQL, file paths, and secrets are never returned to API clients, even with `APP_DEBUG=true`.
- Rate limiters in `AppServiceProvider`: general `api` limiter 60 requests/minute keyed by JWT user id when a valid bearer token is present, otherwise by IP; `api-login` 20/minute per IP; `api-register` 10/minute per IP; failed-login limiter 5 attempts per 60 seconds per email + IP inside the API `LoginRequest`.

## 3. Routes (final project state)

`php artisan route:list --except-vendor` on this project reports **37 routes**: 19 web routes (see `docs/session-2.md`), `GET /api/health`, and **17 `/api/v1` routes**:

| Method | URI | Name | Handler | Access |
| --- | --- | --- | --- | --- |
| GET | `/api/health` | `api.health` | closure in `routes/api.php` | Public (Session 1, unchanged) |
| POST | `/api/v1/auth/register` | `api.v1.auth.register` | `Api\V1\AuthController@register` | Public, `throttle:api-register` |
| POST | `/api/v1/auth/login` | `api.v1.auth.login` | `Api\V1\AuthController@login` | Public, `throttle:api-login` |
| GET | `/api/v1/auth/me` | `api.v1.auth.me` | `Api\V1\AuthController@me` | `auth:api` |
| POST | `/api/v1/auth/refresh` | `api.v1.auth.refresh` | `Api\V1\AuthController@refresh` | `auth:api` |
| POST | `/api/v1/auth/logout` | `api.v1.auth.logout` | `Api\V1\AuthController@logout` | `auth:api` |
| GET | `/api/v1/categories` | `api.v1.categories.index` | `Api\V1\CategoryController@index` | Public |
| GET | `/api/v1/categories/{category}` | `api.v1.categories.show` | `Api\V1\CategoryController@show` | Public (slug binding) |
| GET | `/api/v1/posts` | `api.v1.posts.index` | `Api\V1\PostController@index` | Public |
| POST | `/api/v1/posts` | `api.v1.posts.store` | `Api\V1\MyPostController@store` | `auth:api` |
| GET | `/api/v1/posts/{post}` | `api.v1.posts.show` | `Api\V1\PostController@show` | Public, numeric ID, published only |
| PUT, PATCH | `/api/v1/posts/{post}` | `api.v1.posts.update` | `Api\V1\MyPostController@update` | `auth:api` + owner |
| DELETE | `/api/v1/posts/{post}` | `api.v1.posts.destroy` | `Api\V1\MyPostController@destroy` | `auth:api` + owner |
| GET | `/api/v1/posts/slug/{post}` | `api.v1.posts.show.slug` | `Api\V1\PostController@show` | Public, slug compatibility alias |
| POST | `/api/v1/posts/{post}/comments` | `api.v1.posts.comments.store` | `Api\V1\CommentController@store` | `auth:api`, numeric ID, published only |
| POST | `/api/v1/posts/slug/{post}/comments` | `api.v1.posts.comments.store.slug` | `Api\V1\CommentController@store` | `auth:api`, slug compatibility alias |
| DELETE | `/api/v1/comments/{comment}` | `api.v1.comments.destroy` | `Api\V1\CommentController@destroy` | `auth:api` + comment author |
| GET | `/api/v1/my/posts` | `api.v1.my.posts.index` | `Api\V1\MyPostController@index` | `auth:api` |

All `/api/v1` routes are inside `Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')`. The route table was confirmed with `php artisan route:list --except-vendor` on this project.

## 4. Implementation details

### 4.1 Controllers

| Controller | Responsibility | Key details |
| --- | --- | --- |
| `Api\V1\AuthController` | Register, login, current user, refresh, logout. | Register reuses `Auth\RegisterRequest`, creates the user via `User::create`, logs in through `Auth::guard('api')->login()`, returns 201. Login checks the failed-attempt limiter, calls `Auth::guard('api')->attempt()`, records failures / clears attempts, returns the generic 401 on failure. `tokenResponse()` builds the token payload with `UserResource`. `refresh()` and `logout()` catch `JWTException` and return 401 `Token is invalid or has expired.` |
| `Api\V1\CategoryController` | Category directory and single category. | `index` uses `withCount(['posts as published_posts_count' => published()])`, ordered by name. `show` loads the published count, paginates published posts (author, category, comment count, newest published first), sets the `posts` relation, and adds top-level `meta`/`links`. |
| `Api\V1\PostController` | Public post listing and detail (ID route and slug alias). | `index` uses `Post::published()`, eager-loads author/category, counts comments, escapes LIKE wildcards for search, filters by category slug via `whereHas`, orders by `published_at` then `id` descending, paginates with `withQueryString()`, returns `PostSummaryResource`. `show` aborts 404 `Post not found.` unless `isPublished()`, then loads author, category, comments with authors oldest first, and comment count; returns `PostResource`. |
| `Api\V1\MyPostController` | Owner's post list and create/update/delete. | `index` starts from `$request->user('api')->posts()`, newest `updated_at`, paginated summaries. `store` creates through the user's `posts()` relation with `Post::uniqueSlug()`; draft → `published_at = null`; published → explicit date or now. `update` re-checks `Gate::forUser($request->user('api'))->authorize('update', $post)` and writes only explicit attributes; slug regenerated only when the title changes. `destroy` re-checks the `delete` policy and returns 204. |
| `Api\V1\CommentController` | Create and delete comments as the JWT user. | `store` re-checks `abort_unless($post->isPublished(), 404, 'Post not found.')`, creates through `$post->comments()->create()` with `user_id` from the token and validated `body`, loads the author, returns `CommentResource` with 201. `destroy` authorises with `Gate::forUser($request->user('api'))->authorize('delete', $comment)` via `CommentPolicy`, deletes the comment, returns 204 with an empty body. |

### 4.2 Form requests

| Request | Used by | Rules and behaviour |
| --- | --- | --- |
| `Api\V1\LoginRequest` | `AuthController@login` | Trims/lowercases email. `email` required/string/email; `password` required/string. Failed-attempt limiter: 5 attempts per email + IP per 60 seconds → 429 with `Retry-After`. |
| `Api\V1\PaginationRequest` | `CategoryController@show`, `MyPostController@index` | `page` optional integer ≥ 1; `per_page` optional integer 1–50; default 10, max 50. |
| `Api\V1\ListPostsRequest` | `PostController@index` | Extends pagination with `search` (nullable string, max 100) and `category` (nullable string, max 255); trims both. |
| `Api\V1\StorePostRequest` | `MyPostController@store` | Extends the website request (`title` required string max 255; `category_id` required integer exists; `body` required string 10–50,000; `status` enum `draft`/`published`) and adds `published_at` nullable date. |
| `Api\V1\UpdatePostRequest` | `MyPostController@update` | Authorises via `PostPolicy` before validation (403 for non-owners, even with invalid input). PUT: all four content fields required. PATCH: `sometimes\|required`. Optional `published_at` date. |
| `Api\V1\StoreCommentRequest` | `CommentController@store` | Aborts 404 `Post not found.` unless the route post is published; inherits `body` required string 2–1000 with the website messages. |

### 4.3 Resources

| Resource | Fields |
| --- | --- |
| `UserResource` | `id`, `name`, `email`, `email_verified_at`, `created_at` — only the authenticated user's own safe fields. |
| `AuthorResource` | `id`, `name` — used inside posts and comments; never exposes email addresses. |
| `CategoryResource` | `id`, `name`, `slug`, `published_posts_count` (when counted), `posts` (post summaries, when loaded), `created_at`, `updated_at`. |
| `PostSummaryResource` | `id`, `title`, `slug`, `excerpt` (plain text, 180 chars), `status`, `author` (when loaded), `category` (when loaded), `published_at`, `comments_count` (when counted), `created_at`, `updated_at` — no `body`, no embedded comments. |
| `PostResource` (extends summary) | Adds `body`, `reading_time`, `is_public`, `comments` (when loaded). |
| `CommentResource` | `id`, `body`, `author` (when loaded), `created_at`, `updated_at`. |

### 4.4 Configuration, model, and policies

- **JWT config (`config/jwt.php`):** published from the package with defaults — `secret => env('JWT_SECRET')`, `ttl` 60 minutes, `refresh_ttl` 20160 minutes (14 days), `algo` HS256, `blacklist_enabled` true, `blacklist_grace_period` 0.
- **Secret:** `JWT_SECRET` generated for this project with `php artisan jwt:secret`; it exists only in the ignored project `.env`. `.env.example` contains a blank `JWT_SECRET=` placeholder. The secret was never printed in docs, returned by the API, or written into repository files.
- **Guards (`config/auth.php`):** default `web` guard unchanged (`session`, provider `users`); added `api` guard `['driver' => 'jwt', 'provider' => 'users']`.
- **`App\Models\User`:** implements `PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject` (`getJWTIdentifier()` returns the key; `getJWTCustomClaims()` returns `[]`), keeping `$fillable`, `$hidden`, `hashed` cast, and relationships.
- **Policies:** `PostPolicy` (`view`, `update`, `delete` require `$user->id === $post->user_id`) and `CommentPolicy` (`delete` requires `$user->id === $comment->user_id`), both registered in `AppServiceProvider::boot()` and shared by the API and the website.
- **Numeric ID binding:** `Post::resolveRouteBinding()` returns `null` when binding on the primary key and the value is not all digits (`ctype_digit`), so `1abc`, `-1`, or a slug on `/api/v1/posts/{post}` return **404** rather than being coerced by MySQL to post `1`. Slug binding remains on the separate `/posts/slug/{post:slug}` route. Comment routes use `whereNumber()`.
- **No new migrations, seeders, factories, or schema changes.** JWT blacklist and rate-limiter counters use the configured cache store (`database` locally, `array` in tests).

## 5. Guard separation

- Website: `web` guard (session driver) — cookies, CSRF, `auth` middleware, redirects to `login`/`dashboard`.
- API: `api` guard (`jwt` driver, same `users` provider) — protected routes use `auth:api`; guest failures return JSON **401**, never a redirect.
- A browser session cookie does not authenticate API calls, and API register/login do not start a browser session. This is covered by `test_a_browser_session_does_not_grant_access_to_jwt_protected_routes` and `test_a_jwt_login_does_not_start_a_browser_session`.
- Tokens are sent as `Authorization: Bearer <token>`. Refresh and logout blacklist the token used; with a zero grace period old tokens fail immediately.

## 6. Security controls and how they were verified on this project

| Control | Enforcement | Verified on this project by |
| --- | --- | --- |
| Invalid credentials return no token | Generic 401 for wrong password and unknown email | `AuthApiTest`; live API matrix checks 28–29 (identical 401 message) |
| Missing/malformed/blacklisted tokens rejected | `auth:api`; JWT validation; blacklist | `AuthApiTest`, `PostApiTest`, `CommentApiTest`; live checks for missing token, malformed token, post-refresh token rejection, post-logout token rejection |
| Refresh replaces and blacklists old token | Package refresh with `blacklist_grace_period = 0` | `AuthApiTest`; live checks: refresh 200 with different token, old token 401, refreshed token valid |
| Post ownership | Author from JWT; `user_id`/`slug` ignored; `PostPolicy` via `UpdatePostRequest::authorize()` and `Gate::forUser()` in controller | `PostApiTest`; live 403 checks for non-owner PUT/PATCH/DELETE with the post unchanged |
| Comment ownership | `CommentPolicy::delete`; `Gate::forUser()` in API destroy; `$user->cannot()` in web destroy | `CommentApiTest`, `CommentTest`; live 403 for non-owner delete with comment intact, 204 for owner delete |
| Draft privacy | `published()` scope / `isPublished()`; 404 `Post not found.` for drafts and future posts on detail and comment routes | `PublicApiTest`, `CommentApiTest`; live checks for draft detail, draft comment, hidden drafts in lists |
| Numeric ID safety | `Post::resolveRouteBinding()` + `whereNumber()` | `PublicApiTest`; live checks for non-numeric post ID, missing ID, deleted post |
| No `user_id` impersonation | Author always the token user; forged fields ignored | `PostApiTest`, `CommentApiTest`; live checks with forged `user_id`/`slug` and `user_id`/`post_id` |
| Validation | Form requests; JSON 422 with `errors`; LIKE wildcards escaped; pagination limits | `PublicApiTest`, `PostApiTest`, `CommentApiTest`, `AuthApiTest`; live checks for `per_page` > 50, invalid register payload, empty create post, whitespace-only comment |
| Safe output | `UserResource` safe fields; `AuthorResource` id/name only; tests assert `password`/`remember_token` absent | `AuthApiTest`; live checks inspect login, register, `/auth/me`, and comment responses for hidden hash/remember token |
| Rate limiting | General 60/min; login 20/min per IP; register 10/min per IP; failed logins 5 per 60 s per email + IP | Feature tests `AuthApiTest::test_registration_is_rate_limited`, `test_login_is_rate_limited_after_five_failed_attempts`, `PublicApiTest::test_general_api_rate_limit_is_applied`, `PublicApiTest::test_general_api_rate_limit_responses_are_clean_json_with_headers`, `ErrorHandlingApiTest::test_login_lockout_responses_are_clean_json_with_retry_after` — the 71-check live matrix did **not** separately drive any limiter to a live 429 |
| Clean error bodies | JSON renderers in `bootstrap/app.php`; generic 500 | `ErrorHandlingApiTest`; live checks for JSON 404/405, 403/422 body shape, and 401 body |
| Secret isolation | `JWT_SECRET` only in ignored `.env`; `.env.example` blank | `.env` is untracked and ignored in the local Git repository; grep audit of repository files (section 10) |

## 7. Database changes and isolation

- **No new migrations or schema changes** were added by the API; it uses the existing `users`, `categories`, `posts`, and `comments` tables.
- **Final state of both databases (verified after all runs):**
  - `tau_sen305_joel_blog`: 6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments; max user id 6, max post id 18.
  - `tau_sen305_joel_blog_testing`: the same seeded baseline, including after the final reseed following the idempotency check.
- **Account isolation:** `tau_sen305_joel` has privileges only on `tau_sen305_joel_blog` and `tau_sen305_joel_blog_testing`; `SHOW DATABASES` as that account lists only those two application databases (plus `information_schema`/`performance_schema`); selecting from the reference project's database returns `ERROR 1142 ... SELECT command denied` (exit 1).

### 7.1 Contamination incident during live verification and remediation

During an earlier live-verification pass, **two PHP server processes were listening on port 8000** at the same time. Some verification traffic consequently reached the main database `tau_sen305_joel_blog` instead of the testing database; the main database temporarily grew to 12 users and 20 posts from test registrations/posts.

Remediation taken on this project:

1. Both PHP server processes on port 8000 were stopped.
2. The main database was restored with a guarded `php artisan migrate:fresh --seed --force --no-interaction` after confirming the resolved connection name was `tau_sen305_joel_blog`, returning it to the seeded baseline: 6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments; user IDs 1–6 and post IDs 1–18.
3. All live evidence was then **re-run** against a single PHP server started with a temporary `auto_prepend_file` helper outside the repository that forces the runtime database connection to `tau_sen305_joel_blog_testing`. Before the re-runs, a probe registration confirmed the new user appeared only in the testing database (testing users = 7) while the main database stayed at 6 users and contained no probe row.
4. After each re-run the testing database was reset and re-seeded to baseline; the main database was re-checked and remained at 6 users / 18 posts.

All results in section 8 are from the **re-runs against the pinned server**. `php artisan serve` also did not bind reliably in the non-interactive automation shell, so the direct PHP built-in server with Laravel's router script was used for live checks and captures.

## 8. Verification results on this project

### 8.1 Automated test suite

`php artisan test --colors=never`:

```text
Tests:    156 passed (2008 assertions)
Duration: 33.45s
```

This is the final post-correction run on this project (1 January 2027, 0 failed; wall time 35.61s). Earlier runs before the homepage pagination addition recorded 154 passed (1990 assertions); durations vary with machine load. All are actual results on this project. The API test files are unchanged (80 tests); the total includes two new homepage pagination/empty-state tests in `PublicSiteTest`. Breakdown:

| Test file | Tests | Focus |
| --- | --- | --- |
| `tests/Feature/Api/AuthApiTest.php` | 18 | Register/login token payloads, validation, duplicate/invalid email, registration limit, generic login failure, failed-login lockout and scope, `/auth/me`, missing/invalid/expired tokens, refresh (old token invalidated), refresh requires valid token, logout invalidates only current token, guard separation |
| `tests/Feature/Api/PublicApiTest.php` | 20 | Health unchanged, categories counts/sort, category show/pagination/validation/404, posts list pagination/limits, search title+body, LIKE wildcard escaping, search validation, category filter + combined filters, ordering, ID-based post detail with comments, slug alias, numeric-prefix rejection, draft/future 404, missing post 404, unknown route 404, general rate limit |
| `tests/Feature/Api/PostApiTest.php` | 21 | My posts scoping/pagination/auth, create published/draft/scheduled/back-dated, unique slugs, validation, PUT replacement, PATCH partial updates, title-change slug regeneration and collisions, publish→draft removal, reschedule/back-date, ownership 403 on update/delete, delete with comment cascade, 404 on missing IDs, auth required on management routes |
| `tests/Feature/Api/CommentApiTest.php` | 16 | Comment creation by ID with author from token, commenting on another user's published post, comments oldest first, token required, browser session cannot replace JWT, body validation and 2/1000 boundaries, draft/future/own-draft rejection, missing post 404, delete post removes comments and drops counts, owner deletes own comment (204 empty body, gone from post and `comments_count` matches), non-owner delete 403 (including post author, comment retained, forged fields ignored), delete requires valid JWT and is not available to browser sessions, deleting missing comment 404, slug alias creation |
| `tests/Feature/Api/ErrorHandlingApiTest.php` | 5 | 403 bodies clean; login-lockout 429 clean with `Retry-After`; general 429 clean with rate-limit headers; unexpected exception → generic 500 without internals; unsupported method → clean 405 |
| `tests/Feature/BlogFoundationTest.php` | 16 | Session 1 schema, seeders, factories, relationships, scopes, constraints, cascades, API health |
| `tests/Feature/PublicSiteTest.php` | 16 | Public website pages, homepage pagination (6 per page, page 2 differs, drafts/future excluded, empty state), search, filters, categories, draft privacy, API health coexistence |
| `tests/Feature/AuthTest.php` | 12 | Session registration, login, throttling, logout, redirects |
| `tests/Feature/PostManagementTest.php` | 18 | Dashboard stats, post CRUD, slugs, publication dates, ownership, draft privacy |
| `tests/Feature/CommentTest.php` | 12 | Website comment creation and display (8) plus owner-only website comment deletion (4) |
| `tests/Feature/ExampleTest.php` | 1 | `GET /` returns 200 |
| `tests/Unit/ExampleTest.php` | 1 | Framework sanity test |
| **Total** | **156** | **2008 assertions** |

`tests/Feature/Api/ApiTestCase.php` is the shared base class (not a test): `RefreshDatabase`, resets the JWT guard before each request (`forgetUser()` and `unsetToken()`), clears `Carbon::setTestNow()` in `tearDown()`, and provides `loginToken()` (real POST to `/api/v1/auth/login`, asserts 200 and a three-part token) and `assertSameInstant()`.

Code style and manifest checks on this project:

```text
php vendor/bin/pint --test               -> {"tool":"pint","result":"passed"}
composer validate --no-check-publish     -> ./composer.json is valid
composer audit --no-interaction          -> No security vulnerability advisories found. (exit 0)
```

The tests use `RefreshDatabase` against `tau_sen305_joel_blog_testing` with `CACHE_STORE=array` and never touch `tau_sen305_joel_blog`. After the final test run the testing database was re-seeded to baseline.

### 8.2 Live API verification matrix — 71 passed, 0 failed

Temporary Node.js script outside the repository, run against the pinned local server and testing database. Actual result: **71 passed, 0 failed (total 71)**. All 71 checks:

```text
PASS  health 200 and expected payload
PASS  categories list 200 array with 8 categories
PASS  categories expose slug, name, published_posts_count
PASS  technology category exists with published posts
PASS  view category 200 with paginated posts
PASS  view category meta.total matches published count
PASS  view category posts are all published
PASS  unknown category slug returns 404 JSON
PASS  posts list 200 paginated
PASS  posts list contains published summaries without body
PASS  search posts 200 and only published
PASS  filter posts by category returns matching published posts
PASS  filter by category total matches category count
PASS  per_page above 50 returns 422
PASS  view published post by numeric id returns 200 detail
PASS  post detail author exposes only id and name
PASS  draft post by id returns 404 Post not found.
PASS  missing post id returns 404 Resource not found.
PASS  non-numeric post id returns 404 (no coercion)
PASS  slug compatibility alias returns 200 for published post
PASS  unknown API route returns JSON 404
PASS  unsupported HTTP method returns JSON 405
PASS  register validation errors return 422
PASS  register valid returns 201 with 3-part bearer token
PASS  register normalises email and returns safe user fields
PASS  register response hides password/remember_token
PASS  duplicate email registration returns 422
PASS  wrong password login returns 401 generic message
PASS  unknown email login returns the identical 401 message
PASS  seeded user login returns 200 with token
PASS  login response hides hash, remember token and password
PASS  registered user login returns 200 with token
PASS  me without token returns 401
PASS  me with malformed token returns 401
PASS  me with valid token returns 200 safe account
PASS  refresh returns 200 with a different 3-part token
PASS  old token is rejected immediately after refresh (blacklist)
PASS  refreshed token authenticates /auth/me
PASS  create post without token returns 401
PASS  create post validation returns 422 with field errors
PASS  create draft post returns 201 owned by the token user
PASS  forged user_id and slug are ignored on create
PASS  new draft stays hidden on public detail (404 Post not found.)
PASS  my posts lists only token owner posts including drafts
PASS  create published post returns 201 with public detail shape
PASS  non-owner PUT update returns 403
PASS  non-owner update left the post unchanged
PASS  non-owner PATCH update also returns 403
PASS  owner PUT update returns 200 and keeps ownership
PASS  owner update validation returns 422
PASS  create comment without token returns 401
PASS  comment on draft post by id returns 404 Post not found.
PASS  whitespace-only comment returns 422
PASS  create comment on published post returns 201
PASS  comment author comes from token and forged fields ignored
PASS  comment response hides sensitive internals
PASS  non-owner comment delete returns 403
PASS  non-owner delete left the comment intact
PASS  non-owner post delete returns 403
PASS  non-owner delete left the post intact
PASS  comment owner delete returns 204 with empty body
PASS  deleted comment is gone and comments_count matches
PASS  deleting an already-deleted comment returns 404
PASS  slug alias comment creation returns 201
PASS  slug alias comment can be deleted by its owner
PASS  owner deletes draft post returns 204 empty body
PASS  owner deletes published post returns 204 empty body
PASS  deleted post returns 404 Resource not found.
PASS  logout returns 200 with logged-out message
PASS  logged-out token is rejected with 401
PASS  logging out again with the blacklisted token returns 401
```

Before this run the testing database had 7 users (after the pre-run probe); after the post-run reset both testing and main databases were at 6 users / 8 categories / 18 posts / 36 comments. Main stayed at 6 users / 18 posts throughout.

### 8.3 Live web-flow verification — 33 passed, 0 failed

Re-run on the pinned server: **33 passed, 0 failed (total 33)**. The full check list and flow coverage are in `docs/session-2.md` section 9. Testing database reset to baseline after the run.

### 8.4 Newman collection run — 50 assertions, 0 failed

The actual Postman collection was executed with the real **Newman 6.2.3 CLI** (installed in a temporary folder outside the repository):

```text
newman run docs/api_collection.json -e postman/TAU-SEN305-Blog-API.postman_environment.json --env-var base_url=http://127.0.0.1:8000
```

Actual result:

| Metric | Value |
| --- | --- |
| Collection | `docs/api_collection.json` (byte-identical to `postman/TAU-SEN305-Blog-API.postman_collection.json`; SHA-256 `7F559E4B01C73A6722908AEC17654606791DAB6C8DF79EC3B6A49D4B25DCCEA4` for both) |
| Requests in collection | 18 requests in 7 folders |
| HTTP requests executed by Newman | 21 (the 18 collection requests plus script-driven verification calls via `pm.sendRequest`) |
| Test scripts | 18 |
| Pre-request scripts | 1 |
| **Assertions** | **50 total, 50 passed, 0 failed** |
| Run duration | 18.6 s |
| Exit code | 0 |

The run registered a disposable tester user in `tau_sen305_joel_blog_testing`; the testing database was reset and re-seeded to baseline afterwards, and the main database stayed unchanged. This is a genuine Newman execution — not a Postman GUI run and not a simulation.

### 8.5 Live API evidence capture — 36 assertions, 16 cases

A temporary Node.js capture script outside the repository exercised a live API sequence against the pinned server and verified results before rendering the evidence images. Actual result: **36 live-sequence assertions passed, 16 cases captured**. Before the capture the testing database had 7 users / 19 posts from the capture steps; the main database stayed at 6 users / 18 posts. After the capture the testing database was reset to baseline.

## 9. Collection and API documentation files

| File | Description |
| --- | --- |
| `docs/api_collection.json` | Required importable Postman Collection v2.1.0 — 18 requests in 7 folders: System (Health Check), Authentication (Register, Login, Get Current User, Refresh Token), Categories (List Categories, View Category), Posts (List Posts, Search Posts, Filter Posts by Category, View Post by `{{post_id}}`), Comments (Create Comment on `{{post_id}}`, Delete Comment `DELETE /api/v1/comments/{{comment_id}}`), My Posts (My Posts, Create Post, Update Post, Delete Post), Session (Logout). Byte-identical copy of the `postman/` collection. |
| `postman/TAU-SEN305-Blog-API.postman_collection.json` | Maintained source collection with the same content. |
| `postman/TAU-SEN305-Blog-API.postman_environment.json` | Optional local environment `TAU-SEN305 Blog API - Local` with `base_url = http://localhost:8000`, blank `jwt_token`, ID/slug variables, and non-secret demo/test input values. |
| `docs/api.md` | Full API reference: quick start, auth flow, conventions, every endpoint, parameters, request/response examples, status codes, security summary, and collection usage. |

Collection behaviour (verified by the Newman run above):

- Collection-level bearer auth `Authorization: Bearer {{jwt_token}}`; Register, Login, and Health override with "No Auth".
- Register and Login store the JWT in `jwt_token` (and user id in `current_user_id`); Refresh replaces the token; Logout clears it.
- List Categories stores `category_slug` and `category_id`; list/detail requests store `post_id` (and `post_slug`); Create Comment stores `comment_id`; Delete Comment asserts **204** with empty body, verifies via `pm.sendRequest` that the comment no longer appears and `comments_count` matches, then clears `comment_id`; Create Post stores `post_id`; Delete Post verifies the post returns 404 and clears the post variables.
- Register's pre-request script generates a unique `api.tester+<timestamp>@example.com` address and chains the credentials into Login, so the collection can run repeatedly.
- The collection contains no real secrets: `{{base_url}} = http://localhost:8000`, blank `jwt_token`, and only local demo/test values (`adaeze.okafor@example.com` / `password`, `Password123`).

## 10. API evidence screenshots and secret audit

### 10.1 Method — local live HTTP evidence console

Neither Postman nor a completed Thunder Client capture session was available for this project (Postman is not installed; Thunder Client 3.3.0 is installed in VS Code, but reliable GUI capture automation was not practical on this workstation), so **no Postman or Thunder Client screenshot is claimed or shown**. Instead, **16 API evidence PNGs** were generated for this project and saved in `screenshots/api/` as `s3-api-*.png`:

1. A temporary Node.js script (outside the repository) sent real HTTP requests to this project's running Laravel server on `127.0.0.1:8000` (pinned to the testing database) and recorded the genuine status codes, headers, and JSON bodies.
2. Those real request/response pairs were placed into a temporary local HTML page (`API Evidence` console, also outside the repository) that states it is a live HTTP evidence view with JWT values hidden and no passwords or `.env` values shown.
3. Headless Google Chrome rendered that page at a 1366px viewport and saved the full-page PNGs.

The console's assertions confirmed the responses were genuine (for example: login returns JWT metadata and hides credentials; refresh issues a different token and the old token is rejected; non-owner update/delete returns 403 with the standard authorisation message; owner delete returns 204 and the resource is gone; validation returns 422 with title errors; logout makes the token rejected). Failure cases (401, 403, 404, 422) show the real error responses returned by the server.

| File (in `screenshots/api/`) | Case | Image size |
| --- | --- | --- |
| `s3-api-auth-login-200.png` | Login 200 | 1366×901 |
| `s3-api-auth-me-200.png` | Current user 200 | 1366×900 |
| `s3-api-auth-refresh-200.png` | Refresh token 200 | 1366×900 |
| `s3-api-unauthorized-401.png` | Old token rejected 401 after refresh | 1366×900 |
| `s3-api-post-view-by-id-200.png` | Public post detail by numeric ID 200 | 1366×1714 |
| `s3-api-my-posts-200.png` | Owner's posts 200 | 1366×2055 |
| `s3-api-post-create-201.png` | Create post 201 | 1366×1186 |
| `s3-api-post-update-200.png` | Owner updates post 200 | 1366×1186 |
| `s3-api-post-update-403.png` | Non-owner update 403 | 1366×900 |
| `s3-api-post-delete-403.png` | Non-owner delete 403 | 1366×900 |
| `s3-api-post-delete-204.png` | Owner deletes post 204, public detail then 404 | 1366×900 |
| `s3-api-comment-create-by-post-id-201.png` | Comment created by post ID 201 | 1366×900 |
| `s3-api-comment-delete-403.png` | Non-owner comment delete 403 | 1366×900 |
| `s3-api-comment-delete-204.png` | Comment owner delete 204, counts agree | 1366×900 |
| `s3-api-validation-422.png` | Validation failure 422 | 1366×900 |
| `s3-api-logout-200.png` | Logout 200 and token rejected 401 | 1366×900 |

**Secret handling:** JWT values and password fields are masked in the evidence view. No database password, `JWT_SECRET`, `APP_KEY`, `.env` content, or full token appears in any screenshot. The evidence page and capture scripts live in a temporary folder outside the repository and are not delivered as application code.

### 10.2 Repository secret / identity audit

- `.env` (with `APP_KEY`, `JWT_SECRET`, and the database password) is present locally and ignored by `.gitignore`; it is not part of the deliverable source. `.env.example` has blank `APP_KEY=` and `JWT_SECRET=` placeholders and no real credentials.
- API collection and environment files contain only local demo/test values and a blank `jwt_token`.
- Repository text files were grepped for stale reference identity and secret-like values; the documentation set, `.env.example`, `phpunit.xml`, and footer carry only Joel Olubusoro Igbekele / `24/10MSS050` and the Joel database/account names. The only remaining reference to the template is the explicit, honest attribution in `README.md` and the docs.
- No `.env`, `vendor/`, `node_modules/`, `.phpunit.result.cache`, log, or temp script is tracked in the local Git repository (`.gitignore` covers `.env`, other `.env.*` files except `.env.example`, `/vendor`, `/node_modules`, `.phpunit.result.cache`, logs, and build output).

## 11. Limitations and unverified items

- **No Postman or Thunder Client screenshots.** Postman is not installed; Thunder Client 3.3.0 is installed in VS Code, but a genuine 16-case Thunder Client capture session was not completed because reliable GUI capture automation was not practical on this workstation. The 16 API screenshots come from the local live HTTP evidence console described above and are labelled accordingly. The collection itself is verified by the actual Newman 6.2.3 run (50 assertions, 0 failed) and can be imported into Postman, Thunder Client or another compatible client.
- **General API rate limit (60/min) live 429 not separately driven.** Covered by feature tests (`test_general_api_rate_limit_is_applied`, `test_general_api_rate_limit_responses_are_clean_json_with_headers`); the 71-check live matrix did not send 61+ requests in one window. Failed-login lockout and registration limit are covered by feature tests (`AuthApiTest`, `ErrorHandlingApiTest`) but were not separately driven to a live 429 in the 71-check matrix either.
- **Randomized-order PHPUnit runs** were not performed for this project; the recorded runs are default-order runs (156 tests passed).
- **No CORS configuration or browser SPA client** was added or verified beyond Laravel defaults.
- **No migration, seeder, factory, or schema changes** were introduced by the API; seeders were not re-run three extra times as a formal check — two extra seed runs against the testing database left counts and IDs unchanged.
- **Local-only Git.** The local Git history is on branch `main` under Joel's confirmed local identity (`Joel Olubusoro <sunnytimothy232@gmail.com>`); no remote is configured and nothing was pushed or published (see `README.md`).
- **`php artisan serve` binding** failed in the automation shell; the direct PHP built-in server documented in the README is the verified fallback.
- **Not implemented (by design):** comment editing, comment pagination, rich text, image uploads, password reset, email verification, profile management, admin panel, category management, API documentation generators, deployment configuration.

## 12. Evidence locations and how to re-run

- Test log: `php artisan test --colors=never` (final post-correction run: 156 passed, 2008 assertions, 33.45s; earlier pre-correction runs: 154 passed, 1990 assertions).
- Newman run: `newman run docs/api_collection.json -e postman/TAU-SEN305-Blog-API.postman_environment.json --env-var base_url=http://127.0.0.1:8000`.
- API reference: `docs/api.md`.
- Screenshots and capture method: `screenshots/README.md`.
- Project overview, setup, and template attribution: `README.md`.
