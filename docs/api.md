# TAU-SEN 305 Blog — REST API Reference

- **Course:** TAU-SEN 305 — Advanced Web Application Development
- **Student:** Joel Olubusoro Igbekele
- **Matric number:** 24/10MSS050
- **Base URL (local development):** `http://localhost:8000`
- **API version:** `v1`, mounted under `/api/v1`
- **Authentication:** stateless JWT bearer tokens issued by `php-open-source-saver/jwt-auth` **v2.10.0**
- **Content type:** every request with a body is JSON (`Content-Type: application/json`) and every API response is JSON (`Accept: application/json`)
- **Databases:** application `tau_sen305_joel_blog`; automated tests and live verification `tau_sen305_joel_blog_testing`

The browser website in the same Laravel application keeps using its own session-based `web` guard. The API lives on a separate, stateless `api` guard and never starts or reads a browser session. The Session 1 health endpoint `GET /api/health` is unchanged.

This document describes the API implementation delivered in this project (template-based reuse of the reference TAU-SEN 305 project, personalised and verified for Joel Olubusoro Igbekele — see `README.md`):

- The required public post-detail endpoint is **`GET /api/v1/posts/{id}`** (numeric post ID, not slug).
- The required comment-creation endpoint is **`POST /api/v1/posts/{id}/comments`** (numeric post ID, author from JWT).
- **`DELETE /api/v1/comments/{id}`** deletes only the authenticated user's own comment and returns **204 No Content**.
- Separate slug compatibility aliases remain at `GET /api/v1/posts/slug/{slug}` and `POST /api/v1/posts/slug/{slug}/comments`.
- The website also has owner-only comment deletion at `DELETE /comments/{comment}` (covered in section 5).
- The importable Postman collection is provided at **`docs/api_collection.json`** (identical copy of `postman/TAU-SEN305-Blog-API.postman_collection.json`).

## 1. Quick start

```bash
# 1. Log in with a seeded local demo account and copy data.token from the response
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"adaeze.okafor@example.com","password":"password"}'

# 2. Public list (no token). Note the numeric id of the post you want (for example 17).
curl -s "http://localhost:8000/api/v1/posts?per_page=5" -H "Accept: application/json"

# 3. Required public detail endpoint — numeric post ID
curl -s http://localhost:8000/api/v1/posts/17 -H "Accept: application/json"

# 4. Required comment creation — numeric post ID, author from the bearer token
curl -s -X POST http://localhost:8000/api/v1/posts/17/comments \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"body":"Helpful API documentation example comment."}'

# 5. Delete your own comment (204 No Content, empty body)
curl -s -i -X DELETE http://localhost:8000/api/v1/comments/<COMMENT_ID> \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"

# 6. Call a protected endpoint
curl -s http://localhost:8000/api/v1/auth/me \
  -H "Accept: application/json" -H "Authorization: Bearer <TOKEN>"
```

`adaeze.okafor@example.com` / `password` is a seeded **local demonstration** account. It is not a real credential and must never be reused outside local development. Seeded post IDs run from 1 to 18 (14 published, 4 drafts); **IDs are database-generated**, so use the ID returned by `GET /api/v1/posts`, `GET /api/v1/categories/{slug}`, or `POST /api/v1/posts` in your own environment.

## 2. Authentication

### 2.1 How JWT authentication works here

- The package is `php-open-source-saver/jwt-auth` **v2.10.0** (`composer.json` requires `^2.10`). `tymon/jwt-auth` is **not** used.
- `config/auth.php` defines a second guard, `api`, with `driver => 'jwt'` and `provider => 'users'` (the same `users` Eloquent provider as the website). The `web` session guard remains the default.
- `App\Models\User` implements `PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject`:
  - `getJWTIdentifier()` returns the user's primary key.
  - `getJWTCustomClaims()` returns `[]`.
- The signing secret is read from `JWT_SECRET` (`.env`, generated with `php artisan jwt:secret`). `.env` is ignored by Git; `.env.example` contains a blank `JWT_SECRET=` placeholder. The secret is never returned by the API or written into documentation.
- Tokens are signed with **HS256**. The published `config/jwt.php` keeps the package defaults:

| Setting | Default | Meaning |
| --- | --- | --- |
| `ttl` | `60` minutes | Access-token lifetime (`expires_in` = `3600` seconds; `expires_at` in the auth response is the calculated expiry time). |
| `refresh_ttl` | `20160` minutes (14 days) | Window during which a token may be refreshed. |
| `algo` | `HS256` | Signing algorithm. |
| `blacklist_enabled` | `true` | Refreshed and logged-out tokens are blacklisted and rejected immediately. |
| `blacklist_grace_period` | `0` minutes | No grace period: the old token stops working as soon as it is refreshed or logged out. |

- Protected routes use the `auth:api` middleware. The API guard is stateless: a browser session cookie does **not** authenticate API requests, and an API login does **not** create a browser session.
- A valid token identifies the caller in every protected action. The authenticated user id is **never** accepted from the request body, query string, or URL.

### 2.2 Obtaining a token

**Register** — `POST /api/v1/auth/register` creates an account (same rules and input normalisation as the website registration form) and immediately returns a token. Response status **201**.

```json
{
  "name": "API Tester",
  "email": "api.tester@example.com",
  "password": "Password123",
  "password_confirmation": "Password123"
}
```

**Log in** — `POST /api/v1/auth/login` exchanges valid credentials for a token. Response status **200**.

```json
{
  "email": "adaeze.okafor@example.com",
  "password": "password"
}
```

**Token response shape** (returned by register and login, and again by refresh):

```json
{
  "data": {
    "token": "<JWT>",
    "token_type": "bearer",
    "expires_in": 3600,
    "expires_at": "2026-12-30T20:02:25+01:00",
    "user": {
      "id": 1,
      "name": "Adaeze Okafor",
      "email": "adaeze.okafor@example.com",
      "email_verified_at": "2026-12-30T19:00:03+01:00",
      "created_at": "2026-12-30T19:00:03+01:00"
    }
  }
}
```

The password hash and `remember_token` are never included in any response.

Invalid credentials return **401** with the **same generic message** whether the email is unknown or the password is wrong, so the endpoint cannot be used to discover registered email addresses:

```json
{"message": "Invalid email or password."}
```

### 2.3 Using the bearer token

Send the token on every protected request:

```http
Authorization: Bearer <TOKEN>
Accept: application/json
```

Missing, malformed, tampered, expired, blacklisted (logged-out or already-refreshed) tokens are rejected with **401**:

```json
{"message": "Unauthenticated."}
```

Expired tokens are also rejected by `auth:api` even though they are correctly signed. A browser session cookie without a bearer token is likewise unauthenticated (**401**) on API routes.

Do not send a token as a query-string parameter, and do not store tokens in a browser session for the website — the website uses cookies and CSRF protection, not JWTs.

### 2.4 Refresh and logout

- **`POST /api/v1/auth/refresh`** (protected) — the package issues a new token and blacklists the token used for the request. The response has the same shape as login/register (`data.token`, `token_type`, `expires_in`, `expires_at`, `user`). The **old token is rejected with 401 immediately afterwards** (blacklist grace period is `0`). Refreshing without a valid token returns **401**; an expired, blacklisted, or already-refreshed token cannot be refreshed.
- **`POST /api/v1/auth/logout`** (protected) — blacklists the current token and returns **200**:

  ```json
  {"message": "You have been logged out."}
  ```

  The token cannot be used again; other tokens issued to the same user earlier remain valid until they expire, are refreshed, or are logged out. Logging out with an invalid token returns **401**.

## 3. Base URL, versioning, and response conventions

- Local base URL: `http://localhost:8000`. All versioned endpoints below are relative to `/api/v1` (for example `GET http://localhost:8000/api/v1/posts/17`).
- `GET /api/health` is the unversioned Session 1 health endpoint and remains unchanged: `{"application":"TAU-SEN 305 Blog","status":"ok"}`.
- Collection responses wrap items in `data`. List endpoints add Laravel paginator `links` (first/last/prev/next page URLs) and `meta` (current page, last page, per-page, total, `from`, `to`, page-link list, path).
- Single resources are wrapped in `data` as well (for example `{"data": {...}}`).
- Deleting a post **and deleting a comment** return **204 No Content** with an empty body.
- Dates are ISO-8601 strings with the application timezone offset (`Africa/Lagos`, `+01:00`).
- API errors are always JSON, even without an `Accept: application/json` header, because `bootstrap/app.php` renders every `api/*` exception as JSON. HTTP exceptions (401, 403, 404, 405, 429) are returned as a short `{"message": "..."}` with their normal status and headers (such as `Retry-After`), and unexpected failures return a generic **500** `{"message": "Server Error."}`. Stack traces, exception classes, SQL, file paths, and secrets are never returned to API clients, even when `APP_DEBUG=true` (local development).
- Error bodies use Laravel's standard shapes:
  - Authentication/authorization/not-found/rate-limit errors: `{"message": "..."}`.
  - Validation errors (**422**): `{"message": "...", "errors": {"field": ["..."]}}`.

### 3.1 ID-based routes and slug compatibility

| Concern | Route | Notes |
| --- | --- | --- |
| Public post detail (required) | `GET /api/v1/posts/{id}` | `{id}` is the numeric post ID. Non-digit values (a slug, `1abc`, `-1`) return **404** `Resource not found.` and are never coerced to a different post ID. `0` and missing IDs return **404** `Resource not found.`. Numeric IDs of drafts/future posts return **404** `Post not found.`. |
| Comment creation (required) | `POST /api/v1/posts/{id}/comments` | `{id}` is the numeric post ID with a `whereNumber` route constraint; non-numeric values return **404** `Resource not found.` before any auth check. A numeric draft/future ID returns **404** `Post not found.` (after JWT authentication), a numeric missing ID returns **404** `Resource not found.`, and a missing/invalid JWT on a matching numeric route returns **401**. |
| Comment deletion (new) | `DELETE /api/v1/comments/{id}` | `{id}` is the numeric comment ID with a `whereNumber` route constraint; non-numeric values return **404** `Resource not found.`. A numeric missing/deleted ID returns **404** `Resource not found.` for an authenticated caller and **401** without a valid JWT. |
| Slug compatibility alias (GET) | `GET /api/v1/posts/slug/{slug}` | Public, published posts only, same `PostResource` as the ID route. Draft/future → **404** `Post not found.`; unknown slug → **404** `Resource not found.`. |
| Slug compatibility alias (comments) | `POST /api/v1/posts/slug/{slug}/comments` | Protected, same rules and response as ID-based comment creation; binds the post by slug. |

`App\Models\Post::resolveRouteBinding()` applies a numeric guard when the route parameter is `id` (the default binding field), which is what makes `GET /api/v1/posts/1abc` return **404** instead of letting MySQL coerce `1abc` to `1`. Slug bindings (`/posts/slug/{post:slug}`) are unaffected. The aliases use a separate `/posts/slug/...` URL shape so they never compete with the required ID routes.

**API 404 messages are normalised:** `bootstrap/app.php` preserves the explicit `{"message": "Post not found."}` returned when a post exists but is not public (draft or future-dated), and renders every other API 404 as `{"message": "Resource not found."}` (missing posts/comments/categories, non-numeric IDs, unknown routes).

### Status codes

| Code | Used for |
| --- | --- |
| **200 OK** | Successful reads, login, refresh, update, logout. |
| **201 Created** | Successful registration, post creation, comment creation. |
| **204 No Content** | Successful **post deletion** and successful **comment deletion** (empty body). |
| **401 Unauthorized** | Missing/invalid/tampered/expired/blacklisted token on a protected route; invalid login credentials. On matching routes, authentication is checked before model binding, so a missing token on `DELETE /api/v1/comments/999999` returns **401**, not 404. |
| **403 Forbidden** | Authenticated user is not the owner: updating/deleting another user's post (**PostPolicy**, checked before validation) or **deleting another user's comment** (**CommentPolicy**, including the author of the post the comment belongs to). |
| **404 Not Found** | Unknown route, unknown category slug, missing/non-numeric post or comment ID, unknown post slug on an alias, a draft/future-dated post on a public or comment route. |
| **405 Method Not Allowed** | Unsupported HTTP method for an existing route (for example `POST` to a `PUT/PATCH`-only route). |
| **422 Unprocessable Entity** | Validation failure (field errors under `errors`). |
| **429 Too Many Requests** | Rate limit exceeded (login lockout, registration limit, or general API limit). |
| **500 Internal Server Error** | Unexpected server failure. The client receives only `{"message": "Server Error."}`; details are logged, never returned. |

**Deleting a comment:** ownership is checked with `CommentPolicy::delete()`; anyone other than the comment's author — **including the author of the post the comment belongs to** — receives **403** `{"message": "This action is unauthorized."}` and the comment is left untouched. Request body fields such as `user_id`, `comment_id`, or `post_id` cannot bypass the check; the comment is resolved only from the numeric `{id}` in the URL and the caller only from the JWT.

### Pagination

Paginated endpoints (`GET /api/v1/posts`, `GET /api/v1/categories/{slug}`, `GET /api/v1/my/posts`) accept:

| Query parameter | Rules | Default |
| --- | --- | --- |
| `page` | optional integer, minimum 1 | `1` |
| `per_page` | optional integer, minimum 1, **maximum 50** | `10` |

Invalid values return **422**, for example `per_page=500`:

```json
{
  "message": "The per_page value may not be greater than 50.",
  "errors": {
    "per_page": ["The per_page value may not be greater than 50."]
  }
}
```

Paginated list responses look like this (trimmed example from a real response):

```json
{
  "data": [
    {
      "id": 17,
      "title": "Understanding Customer Feedback for Early-Stage Startups",
      "slug": "understanding-customer-feedback-for-early-stage-startups",
      "excerpt": "Early customer feedback is valuable precisely because it is uncomfortable. ...",
      "status": "published",
      "author": {"id": 6, "name": "David Osei"},
      "category": {
        "id": 7,
        "name": "Business & Entrepreneurship",
        "slug": "business-entrepreneurship",
        "created_at": "2026-12-30T19:00:03+01:00",
        "updated_at": "2026-12-30T19:00:03+01:00"
      },
      "published_at": "2026-12-25T19:00:05+01:00",
      "comments_count": 2,
      "created_at": "2026-12-30T19:00:05+01:00",
      "updated_at": "2026-12-30T19:00:05+01:00"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/v1/posts?per_page=2&page=1",
    "last": "http://127.0.0.1:8000/api/v1/posts?per_page=2&page=7",
    "prev": null,
    "next": "http://127.0.0.1:8000/api/v1/posts?per_page=2&page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 7,
    "links": [{"url": null, "label": "&laquo; Previous", "page": null, "active": false}],
    "path": "http://127.0.0.1:8000/api/v1/posts",
    "per_page": 2,
    "to": 2,
    "total": 14
  }
}
```

The `links` values in your environment use your `APP_URL` / request host. List endpoints preserve the other query parameters (search, category, `per_page`) in pagination links. `GET /api/v1/posts` accepts the optional filters `search` (title or body, max 100 characters, LIKE wildcards escaped) and `category` (category slug); they combine with AND, and an unknown category slug simply yields an empty `data` array (200), not an error.

### Shared resource shapes

**Author** (`author` inside posts and comments) exposes only `id` and `name` — never an email address:

```json
{"id": 1, "name": "Adaeze Okafor"}
```

**Post summary** (used in post lists, category `posts`, and `my/posts`; the full `body` and `comments` are omitted to keep lists small): `id`, `title`, `slug`, `excerpt` (plain-text body truncated to 180 characters), `status`, `author`, `category`, `published_at`, `comments_count`, `created_at`, `updated_at`.

**Post detail** (`GET /api/v1/posts/{id}`, the slug alias `GET /api/v1/posts/slug/{slug}`, and the responses from create/update) adds `body`, `reading_time` (minutes), `is_public` (boolean), and — on the public detail response only — `comments` (oldest first, each with `id`, `body`, `author`, `created_at`, `updated_at`). This is the existing `PostResource`; the ID and slug routes return the same shape.

## 4. Endpoints

### 4.1 Summary

All 18 routes registered for the API (`php artisan route:list --except-vendor` reports 18 API routes in total: the health endpoint plus 17 `/api/v1` routes; the other 19 routes are web routes).

| # | Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- | --- |
| 1 | GET | `/api/health` | Public | Session 1 health check (unchanged) |
| 2 | POST | `/api/v1/auth/register` | Public, rate limited | Create an account and receive a JWT (201) |
| 3 | POST | `/api/v1/auth/login` | Public, rate limited | Exchange credentials for a JWT (200) |
| 4 | GET | `/api/v1/auth/me` | Bearer JWT | Current account details (200) |
| 5 | POST | `/api/v1/auth/refresh` | Bearer JWT | Replace the current token with a fresh one (200) |
| 6 | POST | `/api/v1/auth/logout` | Bearer JWT | Blacklist the current token (200) |
| 7 | GET | `/api/v1/categories` | Public | All categories with published-post counts (200) |
| 8 | GET | `/api/v1/categories/{slug}` | Public | One category with paginated published posts (200) |
| 9 | GET | `/api/v1/posts` | Public | Paginated published posts; `search`, `category`, `page`, `per_page` (200) |
| 10 | GET | `/api/v1/posts/{id}` | Public | **Required ID-based** published post detail with author, category, comments (200/404) |
| 11 | GET | `/api/v1/posts/slug/{slug}` | Public | Slug compatibility alias for #10 (200/404) |
| 12 | GET | `/api/v1/my/posts` | Bearer JWT | The token owner's own posts, including drafts (200) |
| 13 | POST | `/api/v1/posts` | Bearer JWT | Create a post owned by the token owner (201) |
| 14 | PUT, PATCH | `/api/v1/posts/{id}` | Bearer JWT + owner | Replace (PUT) or partially update (PATCH) a post (200/403/404/422) |
| 15 | DELETE | `/api/v1/posts/{id}` | Bearer JWT + owner | Delete a post (204); comments cascade |
| 16 | POST | `/api/v1/posts/{id}/comments` | Bearer JWT | **Required ID-based** comment on a published post (201/401/404/422) |
| 17 | POST | `/api/v1/posts/slug/{slug}/comments` | Bearer JWT | Slug compatibility alias for #16 (201/401/404/422) |
| 18 | DELETE | `/api/v1/comments/{id}` | Bearer JWT + comment author | **New:** delete own comment (204); non-owner 403; missing 404; unauthenticated 401 |

Routes are defined in `routes/api.php`; route names use the prefix `api.v1.` (for example `api.v1.posts.show` for `GET /api/v1/posts/{post}`, `api.v1.posts.show.slug` for the slug alias, `api.v1.comments.destroy` for `DELETE /api/v1/comments/{comment}`).

### 4.2 Public endpoints

#### `GET /api/health`

Unchanged from Session 1. No token required.

```json
{"application": "TAU-SEN 305 Blog", "status": "ok"}
```

#### `POST /api/v1/auth/register`

Creates a user and returns a token (201). Shares the website's `Auth\RegisterRequest` rules and normalisation (name trimmed; email trimmed and lowercased).

| Field | Rules |
| --- | --- |
| `name` | required, string, max 255 |
| `email` | required, string, lowercase email, max 255, unique in `users` |
| `password` | required, confirmed (`password_confirmation`), minimum 8 characters with at least one letter and one number |

`user_id`, `role`, and other extra fields are ignored. Response: [token response](#22-obtaining-a-token) with status **201**.

Validation failure (422), real response:

```json
{
  "message": "Please enter your full name. (and 4 more errors)",
  "errors": {
    "name": ["Please enter your full name."],
    "email": ["Please enter a valid email address."],
    "password": [
      "The password confirmation does not match.",
      "The password field must be at least 8 characters.",
      "The password field must contain at least one number."
    ]
  }
}
```

Rate limit: **10 registration requests per minute per IP** (`throttle:api-register`); the 11th returns **429**.

#### `POST /api/v1/auth/login`

| Field | Rules |
| --- | --- |
| `email` | required, string, email (trimmed and lowercased) |
| `password` | required, string |

- Success: **200** with the token response.
- Wrong password or unknown email: **401** `{"message": "Invalid email or password."}` — identical for both cases, no token.
- **Failed-login lockout:** 5 failed attempts for the same email + IP within 60 seconds lock that pair for the remainder of the window. While locked, every attempt returns **429** with a `Retry-After` header and a JSON message such as `{"message": "Too many login attempts. Please try again in 56 seconds."}`. A successful login clears the failures for that email + IP. Covered by `AuthApiTest::test_login_is_rate_limited_after_five_failed_attempts`; this lockout was not separately driven in the 71-check live matrix for this project.
- **Per-IP ceiling:** 20 login requests per minute per IP (`throttle:api-login`), independent of the email-based failure counter.

#### `GET /api/v1/categories`

Returns every category ordered by name, with `published_posts_count` counting **published** posts only (drafts and future-dated posts are excluded). Not paginated.

```json
{
  "data": [
    {
      "id": 7,
      "name": "Business & Entrepreneurship",
      "slug": "business-entrepreneurship",
      "published_posts_count": 2,
      "created_at": "2026-12-30T19:00:03+01:00",
      "updated_at": "2026-12-30T19:00:03+01:00"
    }
  ]
}
```

#### `GET /api/v1/categories/{category:slug}`

Binds the category by **slug** (404 `{"message": "Resource not found."}` for an unknown slug). Accepts `page` and `per_page` (see [Pagination](#pagination)).

Response: `data` is the category (with `published_posts_count`) containing a `posts` array of the category's paginated **published** posts (newest published first); top-level `meta` and `links` describe the post pagination. Each post summary includes its numeric `id`, which can be used directly with `GET /api/v1/posts/{id}`.

```json
{
  "data": {
    "id": 1,
    "name": "Technology",
    "slug": "technology",
    "published_posts_count": 3,
    "posts": [
      {
        "id": 3,
        "title": "A Beginner's Guide to API Authentication",
        "slug": "a-beginners-guide-to-api-authentication",
        "excerpt": "An API needs a reliable way to answer a simple question: who is making this request? ...",
        "status": "published",
        "author": {"id": 1, "name": "Adaeze Okafor"},
        "category": {"id": 1, "name": "Technology", "slug": "technology", "created_at": "2026-12-30T19:00:03+01:00", "updated_at": "2026-12-30T19:00:03+01:00"},
        "published_at": "2026-12-21T19:00:05+01:00",
        "comments_count": 3,
        "created_at": "2026-12-30T19:00:05+01:00",
        "updated_at": "2026-12-30T19:00:05+01:00"
      }
    ],
    "created_at": "2026-12-30T19:00:03+01:00",
    "updated_at": "2026-12-30T19:00:03+01:00"
  },
  "meta": {"current_page": 1, "from": 1, "last_page": 2, "per_page": 2, "to": 2, "total": 3},
  "links": {
    "first": "http://localhost:8000/api/v1/categories/technology?per_page=2&page=1",
    "last": "http://localhost:8000/api/v1/categories/technology?per_page=2&page=2",
    "prev": null,
    "next": "http://localhost:8000/api/v1/categories/technology?per_page=2&page=2"
  }
}
```

(`meta` also includes `links` and `path`, exactly like Laravel's paginator; trimmed above.)

#### `GET /api/v1/posts`

Returns published posts only (status `published`, `published_at` not null and not in the future), newest published first, paginated (default 10, max 50 per page). Summary objects only — no `body`, no nested comments.

| Query parameter | Rules | Behaviour |
| --- | --- | --- |
| `page` | integer ≥ 1 | Page number. |
| `per_page` | integer 1–50 | Page size, default 10. |
| `search` | nullable string, max 100 | Case-insensitive substring match on **title or body**. Trimmed. `%`, `_`, and `\` are matched literally (LIKE wildcards are escaped). |
| `category` | nullable string, max 255 | Category **slug**; only posts in that category are returned. An unknown slug yields an empty `data` array (200), not an error. |

Search and category filter combine (AND), and drafts/future posts never appear regardless of filters. Validation failure example (422):

```json
{
  "message": "The search term may not be longer than 100 characters.",
  "errors": {"search": ["The search term may not be longer than 100 characters."]}
}
```

See [Pagination](#pagination) for the response envelope.

#### `GET /api/v1/posts/{id}` — required post detail

Binds the post by **numeric ID**. Returns one published post with the existing `PostResource`: `body`, `reading_time`, `is_public: true`, author, category, `comments_count`, and `comments` oldest first.

- **Draft or future-scheduled post:** **404** `{"message": "Post not found."}`. Drafts stay private on the public API **even when the requester is their author**; authors read their own drafts through `GET /api/v1/my/posts`.
- **Missing numeric ID** (for example `999999`) or `0`: **404** `{"message": "Resource not found."}`.
- **Non-numeric value** — a slug such as `understanding-customer-feedback-for-early-stage-startups`, a numeric prefix such as `17abc`, or `-1`: **404** `{"message": "Resource not found."}`. These values are rejected by the numeric guard before any query and are never treated as another post.
- A published post with no comments returns `"comments": []`.

Real response (trimmed):

```json
{
  "data": {
    "id": 17,
    "title": "Understanding Customer Feedback for Early-Stage Startups",
    "slug": "understanding-customer-feedback-for-early-stage-startups",
    "excerpt": "Early customer feedback is valuable precisely because it is uncomfortable. ...",
    "status": "published",
    "author": {"id": 6, "name": "David Osei"},
    "category": {"id": 7, "name": "Business & Entrepreneurship", "slug": "business-entrepreneurship", "created_at": "2026-12-25T19:00:05+01:00", "updated_at": "2026-12-30T19:00:05+01:00"},
    "published_at": "2026-12-25T19:00:05+01:00",
    "comments_count": 2,
    "created_at": "2026-12-30T19:00:05+01:00",
    "updated_at": "2026-12-30T19:00:05+01:00",
    "body": "Early customer feedback is valuable precisely because it is uncomfortable. ...",
    "reading_time": 1,
    "is_public": true,
    "comments": [
      {
        "id": 14,
        "body": "The topic is important and often overlooked. Thanks for bringing attention to it.",
        "author": {"id": 4, "name": "Ibrahim Musa"},
        "created_at": "2026-12-30T19:00:06+01:00",
        "updated_at": "2026-12-30T19:00:06+01:00"
      }
    ]
  }
}
```

#### `GET /api/v1/posts/slug/{slug}` — compatibility alias

Optional slug-based alias kept for older clients. It resolves **published** posts only and returns the same `PostResource` as the ID route. Unknown slug → **404** `{"message": "Resource not found."}`; draft/future slug → **404** `{"message": "Post not found."}`. The collection and the required routes use the ID endpoint; use this alias only if an existing client already has a slug.

### 4.3 Protected authentication endpoints (Bearer JWT)

All three require `Authorization: Bearer <TOKEN>` and return **401** `{"message": "Unauthenticated."}` without a valid token.

#### `GET /api/v1/auth/me`

Returns the token owner's safe account details:

```json
{
  "data": {
    "id": 1,
    "name": "Adaeze Okafor",
    "email": "adaeze.okafor@example.com",
    "email_verified_at": "2026-12-30T19:00:03+01:00",
    "created_at": "2026-12-30T19:00:03+01:00"
  }
}
```

#### `POST /api/v1/auth/refresh`

No body required. Returns a new token in the [token response](#22-obtaining-a-token) shape; the token used to make the request is blacklisted. Invalid/expired token → **401**.

#### `POST /api/v1/auth/logout`

No body required. Blacklists the current token and returns **200** `{"message": "You have been logged out."}`. Later use of that token returns **401**.

### 4.4 Protected post management (Bearer JWT, owner only)

All routes below require a valid JWT; without one they return **401** and change nothing. The author is always `$request->user('api')` (the token owner). `user_id` and `slug` sent in a request body are **ignored**: authors can never be impersonated and slugs are generated by the server. `PostPolicy` and `Gate` enforce ownership: updating or deleting someone else's post returns **403** `{"message": "This action is unauthorized."}`, checked **before** validation so a non-owner cannot probe validation rules on another author's post. A non-existent numeric post id returns **404** `{"message": "Resource not found."}`.

#### `GET /api/v1/my/posts`

Returns **only** the token owner's posts — drafts, future-scheduled, and published — newest `updated_at` first, paginated (`page`, `per_page`, default 10, max 50). Each item is a post summary (no `body`). Other users' posts, including drafts, are never listed.

```json
{
  "data": [
    {
      "id": 18,
      "title": "How Digital Storytelling Is Reshaping Local Culture",
      "slug": "how-digital-storytelling-is-reshaping-local-culture",
      "excerpt": "Stories have always travelled through families, festivals, markets, and oral tradition. ...",
      "status": "draft",
      "author": {"id": 1, "name": "Adaeze Okafor"},
      "category": {"id": 8, "name": "Culture & Arts", "slug": "culture-arts", "created_at": "2026-12-30T19:00:03+01:00", "updated_at": "2026-12-30T19:00:03+01:00"},
      "published_at": null,
      "comments_count": 0,
      "created_at": "2026-12-30T19:00:05+01:00",
      "updated_at": "2026-12-30T19:00:05+01:00"
    }
  ],
  "links": {"first": "...", "last": "...", "prev": null, "next": "..."},
  "meta": {"current_page": 1, "last_page": 2, "per_page": 10, "total": 4, "...": "..."}
}
```

#### `POST /api/v1/posts`

Creates a post owned by the token owner. Response: **201** with a full post resource (no embedded `comments`; `comments_count` is `0`).

| Field | Rules |
| --- | --- |
| `title` | required, string, max 255. A unique URL-safe slug is generated on the server (`-2`, `-3`, … appended on collision). |
| `category_id` | required, integer, must exist in `categories.id`. |
| `body` | required, string, 10–50,000 characters. |
| `status` | required, `draft` or `published`. |
| `published_at` | optional, nullable, valid date. For a `published` post it back-dates (`<= now`) or schedules (`> now`); when omitted a published post is dated now. Drafts always store `published_at = null` (any supplied date is discarded). |

```json
{
  "title": "API docs sample post",
  "category_id": 1,
  "body": "This is a sample body for the API documentation example.",
  "status": "draft"
}
```

Real response (201):

```json
{
  "data": {
    "id": 19,
    "title": "API docs sample post",
    "slug": "api-docs-sample-post",
    "excerpt": "This is a sample body for the API documentation example.",
    "status": "draft",
    "author": {"id": 1, "name": "Adaeze Okafor"},
    "category": {"id": 1, "name": "Technology", "slug": "technology", "created_at": "...", "updated_at": "..."},
    "published_at": null,
    "comments_count": 0,
    "created_at": "2026-12-30T19:02:33+01:00",
    "updated_at": "2026-12-30T19:02:33+01:00",
    "body": "This is a sample body for the API documentation example.",
    "reading_time": 1,
    "is_public": false
  }
}
```

Validation failure (422), real response for an empty body (the rules and messages are inherited from the website's post request, with API-specific messages such as `The selected category does not exist.`, `The post body must be at least 10 characters long.`, and `The status must be either draft or published.`):

```json
{
  "message": "Please enter a title for your post. (and 3 more errors)",
  "errors": {
    "title": ["Please enter a title for your post."],
    "category_id": ["Please choose a category for your post."],
    "body": ["Please write the body of your post."],
    "status": ["Please choose whether the post is a draft or published."]
  }
}
```

A `published` post with a future `published_at` is stored as `published` but stays hidden from all public endpoints until that time (`is_public: false`); it is visible to its owner through `/my/posts`.

#### `PUT /api/v1/posts/{id}` and `PATCH /api/v1/posts/{id}`

Binds the post by numeric **id**. Owner only (403 otherwise).

- **PUT** replaces the content: `title`, `category_id`, `body`, and `status` are all **required**; `published_at` remains optional.
- **PATCH** sends only the fields to change; at least one content field must be present, and any field sent must satisfy the same rules.
- `published_at` (optional date) may be sent to back-date or schedule a published post.
- Publication-date rules: moving to `draft` clears `published_at`; first-time publication (draft → published without an explicit date) sets `published_at = now()`; staying published without `published_at` keeps the existing date.
- Changing `title` regenerates a unique slug (avoiding collisions and ignoring the post itself); sending the same title keeps the existing slug.
- `user_id` and `slug` are never accepted. Author stays the original owner.

Example PATCH:

```json
{"status": "published"}
```

Success returns **200** with the updated full post resource (`is_public` reflects whether it is now publicly visible). Real validation error (422) for a PATCH sending a body that is too short:

```json
{
  "message": "The post body must be at least 10 characters long.",
  "errors": {"body": ["The post body must be at least 10 characters long."]}
}
```

Non-owner (403), returned before validation:

```json
{"message": "This action is unauthorized."}
```

#### `DELETE /api/v1/posts/{id}`

Binds the post by numeric **id**. Owner only (403 otherwise). Deletes the post; its comments are removed by the database `ON DELETE CASCADE` rule. Success: **204 No Content** with an empty body. Later public or owner requests for the deleted post return 404.

### 4.5 Protected comments (Bearer JWT)

#### `POST /api/v1/posts/{id}/comments` — required comment creation

Binds the post by numeric **ID** (`whereNumber` route constraint). Requires a valid JWT (**401** without one). Comments are accepted on **published** posts only:

- A numeric draft or future-dated post ID returns **404** `{"message": "Post not found."}` (even when the caller is its author), checked before body validation.
- A numeric missing post ID returns **404** `{"message": "Resource not found."}`.
- A non-numeric post ID (for example `not-a-number` or `17abc`) does not match the route and returns **404** `{"message": "Resource not found."}` even without a token; a non-public/missing **numeric** ID is checked only after authentication.

| Field | Rules |
| --- | --- |
| `body` | required, string, 2–1000 characters, whitespace-only rejected (trimmed by the request) |

The author is taken from the JWT (`user_id` in the body is ignored) and the post from the route binding. `post_id`, `user_id`, and any other extra fields in the request body are ignored — the post ID comes from the URL and the author from the token. Response: **201** with the safe comment resource:

```json
{
  "data": {
    "id": 37,
    "body": "Helpful API documentation example comment.",
    "author": {"id": 1, "name": "Adaeze Okafor"},
    "created_at": "2026-12-30T19:02:34+01:00",
    "updated_at": "2026-12-30T19:02:34+01:00"
  }
}
```

Validation failure (422), real response for a whitespace-only body:

```json
{
  "message": "Please write a comment before submitting.",
  "errors": {"body": ["Please write a comment before submitting."]}
}
```

Example request with a valid token:

```bash
curl -s -X POST http://localhost:8000/api/v1/posts/17/comments \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"body":"Helpful API documentation example comment.","user_id":999,"post_id":999}'
```

The response author is the token owner (user 1 above), not user 999, and the comment is attached to post 17, not post 999.

Any authenticated user may comment on any published post, including posts by other authors.

#### `POST /api/v1/posts/slug/{slug}/comments` — compatibility alias

Optional slug-based alias for older clients. Same JWT requirement, validation, response (**201**), and error behaviour as the ID route; the post is bound by slug. Unknown slug → **404** `{"message": "Resource not found."}`; draft/future slug → **404** `{"message": "Post not found."}`. The required and documented route is the ID-based `POST /api/v1/posts/{id}/comments`.

#### `DELETE /api/v1/comments/{id}` — new: owner-only comment deletion

Binds the comment by numeric **ID** (`whereNumber` route constraint). Requires a valid JWT (`auth:api`). **Only the comment's author may delete it** — enforced by `App\Policies\CommentPolicy` (`delete(User $user, Comment $comment)` returns `$user->id === $comment->user_id`) and `Gate::forUser($request->user('api'))->authorize('delete', $comment)`.

| Situation | Status | Body | Comment state |
| --- | --- | --- | --- |
| Caller is the comment's author | **204 No Content** | empty | Permanently deleted |
| Caller is signed in but is **not** the comment's author (including the author of the post the comment belongs to) | **403 Forbidden** | `{"message": "This action is unauthorized."}` | Unchanged |
| Missing, malformed, tampered, expired, or blacklisted JWT; or only a browser session cookie | **401 Unauthorized** | `{"message": "Unauthenticated."}` | Unchanged |
| Numeric comment ID does not exist or was already deleted (authenticated caller) | **404 Not Found** | `{"message": "Resource not found."}` | — |
| Non-numeric comment ID (for example `not-a-number`) | **404 Not Found** | `{"message": "Resource not found."}` | — |

Notes:

- Ownership cannot be bypassed through the request body or query string: sending `user_id`, `comment_id`, or `post_id` values (for example another user's ID) changes nothing. The comment is resolved solely from the `{id}` in the URL, and the caller solely from the JWT.
- The 204 response has an empty body, so the collection asserts `pm.response.text() === ''`.
- After deletion, `GET /api/v1/posts/{post_id}` no longer lists the comment and `comments_count` matches the remaining `comments` array.
- Deleting a comment **does not** delete the post or any other comment.
- There is no API endpoint for editing comments; only creation and owner-only deletion are implemented.

Example request and response:

```bash
# Author deletes their own comment
curl -s -i -X DELETE http://localhost:8000/api/v1/comments/37 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

```http
HTTP/1.1 204 No Content
```

```text

```

(empty body)

Example: a different signed-in user tries to delete comment 37 —

```bash
curl -s -X DELETE http://localhost:8000/api/v1/comments/37 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <OTHER_USER_TOKEN>"
```

```json
{"message": "This action is unauthorized."}
```

Deleting the same comment again (now missing) returns **404** `{"message": "Resource not found."}`.

## 5. Website comment deletion (for contrast with the API)

The browser website uses its **session** guard (`web`), not JWT. Signed-in users can comment on published posts, and the comment's author can delete their own comment from the post page (owner-only form with `@csrf`, `@method('DELETE')`, confirmation prompt, and `CommentPolicy` enforcement).

| Method | URI | Name | Access |
| --- | --- | --- | --- |
| DELETE (submitted as POST + `_method=DELETE`) | `/comments/{comment}` | `comments.destroy` | Signed-in (`auth`) + comment author (`CommentPolicy`) |

- **UI:** on `GET /posts/{slug}` the "Delete comment" form is rendered **only** next to the signed-in user's own comments (`@auth` + `auth()->id() === $comment->user_id`). It carries `@csrf`, `@method('DELETE')`, and `data-confirm="Delete your comment? This cannot be undone."`; the existing `public/js/app.js` confirmation handler shows a browser confirm prompt before submitting. There is no comment editing UI.
- **Success:** the comment is deleted and the browser is redirected back to the post page's `#comments` section with the status flash `Your comment has been deleted.`; the refreshed page and comment count no longer include the comment.
- **Non-owner direct request:** `$user->cannot('delete', $comment)` is true, so nothing is deleted and the browser is redirected back to the post's `#comments` section with the error flash `You can only delete your own comments.`.
- **Guest:** redirected to `/login` by the `auth` middleware; nothing is deleted.
- **CSRF:** a missing or wrong `_token` is rejected by Laravel's `VerifyCsrfToken` middleware with **419** and nothing is deleted.
- **Server-side authorization:** the controller checks `$user->cannot('delete', $comment)` through `CommentPolicy`; the Blade conditional is only a convenience, never the security boundary. The route itself is protected by the `auth` middleware.
- **Redirect fallback:** if the comment's post is no longer public (for example it was moved back to draft), the controller redirects to `/posts` instead of the post page. (Deleting a post already removes its comments through the database cascade, so such a comment would normally no longer exist.)

Example form markup rendered for an owner (from `resources/views/posts/show.blade.php`):

```html
<form method="POST" action="http://localhost:8000/comments/37"
    class="comment-delete-form"
    data-confirm="Delete your comment? This cannot be undone.">
    <input type="hidden" name="_token" value="...">
    <input type="hidden" name="_method" value="DELETE">
    <button type="submit" class="btn btn-sm btn-outline-danger">Delete comment</button>
</form>
```

## 6. Security summary

| Control | Behaviour |
| --- | --- |
| Password storage | Existing `hashed` cast; `password` and `remember_token` are hidden and never serialized by `UserResource`. |
| Generic login failure | Same **401** message for unknown email and wrong password — no account enumeration. |
| Token validation | `auth:api` rejects missing, malformed, tampered, expired, blacklisted, and already-refreshed tokens with **401**. |
| Logout / refresh | `blacklist_enabled = true` with `blacklist_grace_period = 0`, so logged-out and refreshed tokens are invalid immediately. |
| Guard separation | Browser session cookies do not authenticate API routes (`auth:api` only), and API login/register do not start a browser session. The website's session authentication is unchanged. |
| ID-route safety | `Post::resolveRouteBinding()` rejects non-digit values on the ID binding (no MySQL `1abc` → `1` coercion); `whereNumber` constrains comment creation and deletion routes; slug compatibility lives on separate `/posts/slug/...` routes. |
| Post ownership | Author comes from the JWT; `user_id` and `slug` inputs are ignored. `PostPolicy` returns **403** for non-owners on update/delete before validation. `/my/posts` is scoped to the token owner and never exposes other users' drafts. |
| Comment ownership | `CommentPolicy::delete()` allows only the comment author. The API checks it with `Gate::forUser($request->user('api'))->authorize('delete', $comment)` (**403** otherwise, before any deletion); the web controller checks `$user->cannot('delete', $comment)` through the same policy (error flash, nothing deleted). Request body fields cannot override ownership. |
| Draft privacy | Public lists/categories/detail and comments use the `published()` scope or `isPublished()`; drafts, future posts, unknown IDs, and non-numeric IDs return **404** (`Post not found.` or `Resource not found.`). |
| Mass assignment | Requests validate only explicit fields and controllers write only explicit attributes; `User::create` receives only `name`, `email`, `password`. |
| CSRF (website only) | Every state-changing web form — including the new comment delete form — carries `@csrf`; the API is stateless and does not use CSRF tokens. |
| Rate limiting | General API: 60 requests/minute keyed by JWT user when authenticated, otherwise by IP. Login route: 20/minute per IP. Registration: 10/minute per IP. Failed logins: 5 per email + IP per 60 seconds, then **429** with `Retry-After`. |
| Search safety | LIKE wildcards `\`, `%`, `_` are escaped; all queries use bound parameters via Eloquent. |
| Error hygiene | API exceptions always render JSON with short messages; model class names, SQL, stack traces, and secrets are not exposed. |
| Secrets | `JWT_SECRET` lives only in the ignored `.env`; `.env.example` has a blank `JWT_SECRET=`. No token or secret is logged or included in the collection; the collection and environment contain only local demo/test values. |

## 7. API collection and Postman

Two identical copies of the importable collection are provided in the project:

| File | Purpose |
| --- | --- |
| **`docs/api_collection.json`** | **Required importable Postman Collection v2.1.0** — **18 requests** in 7 folders: System, Authentication, Categories, Posts, Comments, My Posts, Session. Byte-identical to the `postman/` copy. |
| `postman/TAU-SEN305-Blog-API.postman_collection.json` | Maintained source copy of the same collection. |
| `postman/TAU-SEN305-Blog-API.postman_environment.json` | Optional local environment with `base_url = http://localhost:8000`, blank token/ID variables, and non-secret demo/test input values. The collection also declares every variable it needs, so it runs with or without this environment. |

### Requests in the collection

| Folder | Request | Method and URL |
| --- | --- | --- |
| System | Health Check | `GET {{base_url}}/api/health` |
| Authentication | Register | `POST {{base_url}}/api/v1/auth/register` |
| Authentication | Login | `POST {{base_url}}/api/v1/auth/login` |
| Authentication | Get Current User | `GET {{base_url}}/api/v1/auth/me` |
| Authentication | Refresh Token | `POST {{base_url}}/api/v1/auth/refresh` |
| Categories | List Categories | `GET {{base_url}}/api/v1/categories` |
| Categories | View Category | `GET {{base_url}}/api/v1/categories/{{category_slug}}?per_page=5&page=1` |
| Posts | List Posts | `GET {{base_url}}/api/v1/posts?per_page=5&page=1` |
| Posts | Search Posts | `GET {{base_url}}/api/v1/posts?search={{search_term}}&per_page=10&page=1` |
| Posts | Filter Posts by Category | `GET {{base_url}}/api/v1/posts?category={{category_slug}}&per_page=10&page=1` |
| Posts | View Post | `GET {{base_url}}/api/v1/posts/{{post_id}}` — **ID-based** |
| Comments | Create Comment | `POST {{base_url}}/api/v1/posts/{{post_id}}/comments` — **ID-based** |
| Comments | Delete Comment | `DELETE {{base_url}}/api/v1/comments/{{comment_id}}` — **new, owner-only, 204** |
| My Posts | My Posts | `GET {{base_url}}/api/v1/my/posts?per_page=10&page=1` |
| My Posts | Create Post | `POST {{base_url}}/api/v1/posts` |
| My Posts | Update Post | `PUT {{base_url}}/api/v1/posts/{{post_id}}` |
| My Posts | Delete Post | `DELETE {{base_url}}/api/v1/posts/{{post_id}}` |
| Session | Logout | `POST {{base_url}}/api/v1/auth/logout` |

This covers every required action: register, login, get the authenticated user, refresh, logout, list categories, list posts, search posts, filter by category, get a single post **by ID**, create a post, update a post, delete a post, create a comment **using the post ID**, and delete a comment. The collection has **no** comment-edit request, because no such endpoint exists.

### Collection behaviour

- **Collection-level bearer auth:** `Authorization: Bearer {{jwt_token}}` is defined at the collection level. The Register, Login, and Health requests override it with "No Auth".
- **Automatic token capture:** Register and Login test scripts store the returned JWT in `jwt_token` (and the user id in `current_user_id`). Refresh replaces `jwt_token` with the new token. Logout clears `jwt_token` and `current_user_id`.
- **Chained variables:** List Categories stores `category_slug` (preferring a category with published posts) and `category_id`; View Category, List Posts, and Filter Posts store **`post_id`** (and `post_slug`); View Post checks the returned `id` equals `post_id` and renders `GET {{base_url}}/api/v1/posts/{{post_id}}`; Create Comment uses `POST {{base_url}}/api/v1/posts/{{post_id}}/comments` and stores `comment_id`; **Delete Comment** uses `DELETE {{base_url}}/api/v1/comments/{{comment_id}}`, asserts **204** and an empty body, verifies via `GET {{base_url}}/api/v1/posts/{{post_id}}` that the deleted comment no longer appears and `comments_count` equals `comments.length`, then clears `comment_id`; Create Post stores `post_id` and `my_post_slug`; Update Post refreshes `my_post_slug`; Delete Post verifies `GET {{base_url}}/api/v1/posts/{{post_id}}` returns **404** and clears `post_id`, `post_slug`, and `my_post_slug`.
- **Register pre-request script** generates a unique `api.tester+<timestamp>@example.com` address and chains the new account's email and password into the Login request variables, so the collection can be run repeatedly without colliding on the unique email. To log in as the seeded demo author instead, set `login_email` / `login_password` to the seeded values in the environment (or in the collection variables).
- **Assertions:** every request has tests for status code and response shape. Delete Comment and Logout also use `pm.sendRequest` to verify the effect of the change (comment gone / old token rejected with 401).
- **No real secrets:** the collection contains `{{base_url}} = http://localhost:8000`, a blank `jwt_token`, and only local demo/test input values (`adaeze.okafor@example.com` / `password`, `Password123`). Tokens are captured at runtime and cleared at the end.

### Import and run

1. Start the application (`php artisan serve` or the built-in server command in the README) so `http://localhost:8000` is reachable.
2. **Postman:** **Import** → select `docs/api_collection.json` (recommended; identical to `postman/TAU-SEN305-Blog-API.postman_collection.json`); optionally also import `postman/TAU-SEN305-Blog-API.postman_environment.json`.
3. Select the environment **TAU-SEN305 Blog API - Local** if you imported it; the collection also runs without an environment because every variable is declared in the collection.
4. Run the collection with the Collection Runner in the listed folder order (System → Authentication → Categories → Posts → Comments → My Posts → Session), or send requests individually in that order. Login requires the seeded demo account (or first run Register, which chains its new credentials into Login).
5. Adjust `base_url` if your app runs on another host/port.
6. **Thunder Client (VS Code alternative):** Import → Postman Collection → select `docs/api_collection.json`. Thunder Client imports the requests, variables, JSON bodies, and bearer auth; collection test scripts may not run automatically in every version, so manual token paste into `jwt_token` and manual `post_id`/`comment_id` entry may be needed. The same endpoints and bodies apply.

A collection run mutates data (it registers a user, creates and deletes a test post, adds and deletes a comment), so run it against the local/testing database.

### Validation status, Newman run, and evidence screenshots

- **Validated:** JSON well-formed with no BOM; Postman Collection v2.1.0 schema URI; **18 requests** in 7 folders; `docs/api_collection.json` byte-identical to the `postman/` copy; environment valid; all `{{variables}}` declared; test/scripts parse; JSON bodies valid after variable substitution.
- **Actual Newman run for this project:** the collection was executed with **Newman 6.2.3** (`newman run docs/api_collection.json -e postman/TAU-SEN305-Blog-API.postman_environment.json --env-var base_url=http://127.0.0.1:8000`) against the local server pinned to `tau_sen305_joel_blog_testing`. Result: **50 assertions, 0 failed**; 21 HTTP requests executed (18 collection requests plus script-driven verification calls), 18 test-scripts and 1 pre-request script, total run duration 18.6s. The run created a disposable tester user in the testing database; the testing database was reset and re-seeded to its baseline afterwards. The main database was not used.
- **API evidence screenshots (16):** saved in `screenshots/api/` as `s3-api-*.png`. They are **not** Postman or Thunder Client screenshots (Postman is not installed; Thunder Client 3.3.0 is installed in VS Code but genuine Thunder Client captures were not completed). Each PNG was rendered from a temporary local **live HTTP evidence console** (an HTML page kept outside the repository) populated with the genuine request and response JSON captured immediately beforehand from this project's running server, with JWTs and password fields masked. The console's live capture sequence passed **36 assertions** across 16 cases (view post by ID, my posts, post create/update/delete, 403 ownership denials, comment create/delete, validation 422, auth login/me/refresh/401/logout). Failure cases (403, 422, 401) show the real error responses returned by the server. See `screenshots/README.md` for the full list.
- **Other API checks performed for this project:** a 71-check live API matrix (71 passed, 0 failed) against the same pinned server/testing database, covering health, categories, post listing/search/filter/pagination validation, ID detail and privacy 404s, slug alias, unknown-route 404, 405, registration/login/me/refresh/logout token flows, ownership 403s, validation 422s, comment creation and owner-only deletion, and deleted-resource 404s. The final full PHPUnit suite passed 156 tests (2008 assertions), including 80 API tests; the 71-check matrix and Newman run were recorded before the homepage pagination correction, which does not change API code.
- **Optional client use:** if you want to run the collection interactively in Postman, Thunder Client (installed in VS Code; collection scripts need a paid plan, so set variables and tokens manually) or another Collection v2.1.0 client, import `docs/api_collection.json` and run the folders in order (System → Authentication → Categories → Posts → Comments → My Posts → Session). Mask any token values if you capture screenshots. No Postman/Thunder Client screenshot is claimed for this project.

## 8. Related documentation

- `docs/session-3.md` — REST API implementation, database-isolation incident, live verification, and evidence record for this project.
- `README.md` — project setup, JWT configuration, website and API overview, test results, and template attribution.
- `docs/database-design.md` — Session 1 schema; no migrations or schema changes were added by the web application or API.
- `screenshots/README.md` — screenshot index, capture method, and naming guide.
