# TAU-SEN 305 Blog Platform — Joel Olubusoro Igbekele

A multi-user blog, categories, and comments platform built with **Laravel 12**, **PHP 8.4**, **MySQL 8.4**, **Blade**, **Bootstrap 5.3.3**, and **vanilla JavaScript**, with a secure **JWT-authenticated REST API** built on `php-open-source-saver/jwt-auth`. This repository is the TAU-SEN 305 — Advanced Web Application Development project for **Joel Olubusoro Igbekele**.

| Item | Value |
| --- | --- |
| Student name | **Joel Olubusoro Igbekele** |
| Matric number | `24/10MSS050` |
| Course code | TAU-SEN 305 — Advanced Web Application Development |
| Project folder | `tau-sen305-joel-blog` |
| Application name | TAU-SEN 305 Blog |
| Application timezone | Africa/Lagos (WAT) |
| Development URL | `http://localhost:8000` |
| API base URL | `http://localhost:8000/api/v1` |
| Application database | `tau_sen305_joel_blog` |
| Testing database | `tau_sen305_joel_blog_testing` |

## Template-based reuse (honest attribution)

This project is a **template-based implementation**. The application code, migrations, models, tests, Blade/Bootstrap interface, API collection, and the structure of the technical documentation were reused from the completed TAU-SEN 305 reference project `tau-sen305-holiday-24-10mss054` (authored by Sunny Preye Sunny, matric `24/10MSS054`) at Git HEAD `a01106ae5c1d6ceff4e95a61847abad507a5bc96`. The reference's **151 tracked files** were exported with `git archive`; the reference's `.git`, `.env`, `vendor/`, `node_modules/`, and original `screenshots/` were **not** copied.

What was changed and produced for this project:

- **Identity and environment personalisation:** `.env.example` (database name and account), `phpunit.xml` (testing database, with `force="true"`), and the site footer (`Joel Olubusoro Igbekele · Matric No. 24/10MSS050`). A fresh `.env` with a new `APP_KEY`, a new `JWT_SECRET`, and a new local database password was generated for this project.
- **Fresh local databases** `tau_sen305_joel_blog` and `tau_sen305_joel_blog_testing` and a dedicated MySQL account `tau_sen305_joel` granted privileges only on those two databases.
- **Joel's own verification:** the full test suite, live API matrix, live web flow, real Newman collection run, database-isolation probes, and fresh screenshots were run against this project and its testing database. These results are recorded below and in `docs/session-1.md`, `docs/session-2.md`, and `docs/session-3.md`.
- **Fresh screenshots:** 18 web screenshots (including refreshed desktop/mobile homepage captures showing the pagination control) and 16 API evidence-console captures were generated from this running project (`screenshots/README.md`).

The core feature code and test suite were **not independently written by Joel**; they are the reference implementation reused with the personalisation above. After the compliance audit, the public homepage was corrected to paginate published posts directly at `/` (six per page), with feature tests and refreshed homepage screenshots added as a genuine follow-up change. No unrelated redesign, category management, or extra endpoints were added.

A requirement-by-requirement matrix linking each lecturer requirement to its implementation, evidence and completion status is in [`docs/requirements-traceability.md`](docs/requirements-traceability.md).

## Verification snapshot (1 January 2027)

All results below were produced on this project, on a PHP server verified to use only `tau_sen305_joel_blog_testing`, unless stated otherwise.

| Check | Actual result |
| --- | --- |
| `php artisan test` | **156 passed (2008 assertions)**, 0 failed; final run 33.45s (PHPUnit duration) |
| Homepage pagination | `/` shows six published posts per page, `/?page=2` shows the next six, drafts/future posts are excluded; verified live and by new `PublicSiteTest` cases |
| `php vendor/bin/pint --test` | passed (`{"tool":"pint","result":"passed"}`) |
| `composer validate --no-check-publish` | `./composer.json is valid` |
| `composer audit --no-interaction` | `No security vulnerability advisories found.` (exit 0) |
| `php artisan route:list --except-vendor` | **37 routes**: 19 web, `GET /api/health`, 17 `/api/v1` routes |
| Live API verification matrix | **71 passed, 0 failed** against the pinned testing database |
| Live web application flow | **33 passed, 0 failed** against the pinned testing database |
| Newman run of `docs/api_collection.json` | **50 assertions, 0 failed**; 18 requests executed as 21 HTTP calls (including script-driven verification calls), 18 test-scripts, 1 pre-request script, 18.6s |
| Live API evidence sequence (console captures) | **36 assertions passed**, 16 cases captured by a temporary local HTTP evidence console (not Postman or Thunder Client) |
| Web screenshots | **18** fresh full-page PNGs from this running project; homepage desktop/mobile refreshed after the pagination correction; 0px horizontal overflow on all |
| API evidence screenshots | **16** PNGs from the temporary local HTTP evidence console, populated from real HTTP responses of this running project (not API-client screenshots) |
| Database isolation probe | probe account landed in `tau_sen305_joel_blog_testing`; `tau_sen305_joel_blog` stayed at its **6-user** baseline |
| Final database counts | main and testing: **6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments** |

## Technology stack

| Component | Version / status |
| --- | --- |
| PHP | 8.4.29 (Composer constraint `^8.2`) |
| Laravel | 12.78.0 (`laravel/framework` `^12.0`) |
| Composer | 2.11.4 |
| MySQL | 8.4.9 (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) |
| Blade + Bootstrap 5 | Server-rendered Blade templates with Bootstrap **5.3.3** served locally from `public/assets/bootstrap/` (no CDN) |
| Vanilla JavaScript | `public/js/app.js` — delete confirmation prompt and live textarea character counter |
| Custom CSS | `public/css/app.css` — editorial "ink & paper" theme, no CSS framework build step |
| Testing | PHPUnit 11.5.58 (`php artisan test`) |
| Code style | Laravel Pint 1.33.0 |
| JWT authentication | `php-open-source-saver/jwt-auth` **v2.10.0** (with `lcobucci/jwt` 5.7.2, `namshi/jose` 7.2.3, `symfony/polyfill-php56` 1.20.0) |
| Evidence tooling (temporary helpers outside the repository) | Node.js v26.15.0 (HTTP checks, homepage recapture script and console evidence page; `newman` 6.2.3 installed in a temporary folder) and headless Google Chrome 159.0.8154.113 (screenshots). Thunder Client 3.3.0 is installed in VS Code, but no genuine Thunder Client screenshots were captured; Postman is not installed. |

No React, Vue, Next.js, or separate frontend application is used, and no npm/Vite build step is required. `tymon/jwt-auth` is **not** used; the required package is `php-open-source-saver/jwt-auth`.

## Features

### Session 1 — Foundation (reused from the reference)

- Laravel 12 application configured with application name `TAU-SEN 305 Blog`, timezone `Africa/Lagos`, URL `http://localhost:8000`, and a fresh application key.
- Four application tables: `users`, `categories`, `posts`, and `comments`, plus Laravel's framework support tables.
- Unique constraints on `users.email`, `categories.name`, `categories.slug`, and `posts.slug`; a composite index on `posts (status, published_at)`; explicit foreign-key delete rules (`posts.user_id` cascade, `posts.category_id` restrict, `comments.post_id` cascade, `comments.user_id` cascade).
- Eloquent models with Laravel 12 `$fillable` / `$hidden` properties, casts, relationships, and `published()` / `draft()` query scopes; `PostStatus` string-backed enum (`draft`, `published`); URL-safe slugs normalised on save and generated when blank.
- Factories for all four models and repeat-safe seeders for **6 users, 8 categories, 18 posts (14 published, 4 drafts), and 36 comments**. Re-running `db:seed` leaves counts and IDs unchanged.
- `/api/health` JSON health endpoint and `/up`.

### Session 2 — Web application

- **Public website:** editorial homepage with live statistics, a featured post from the current page, **paginated published posts directly at `/` (six per page, with pagination links and an empty state)**, top six categories; searchable and category-filterable post listing (six per page, filters combined and preserved through pagination); single-post page with author, category, date, reading time, comments, related posts, and comment form; categories directory with published post counts; per-category post pages with pagination and empty states. (Homepage pagination was added after the compliance audit, together with feature tests and refreshed homepage screenshots.)
- **Draft privacy:** only published, past-dated posts appear publicly; drafts, future-dated posts, and unknown slugs return **404**, even for their own author.
- **Session-based authentication:** registration, login with optional "remember me", logout, validation with old input, login throttling after five failed attempts, session regeneration on sign-in, and session invalidation plus CSRF rotation on logout.
- **Author dashboard:** live statistics for the signed-in user's own content and the five most recently updated own posts.
- **Post management with ownership:** owners can list, create, edit, update, and delete their own posts. Slugs are generated on the server and kept unique; publishing sets `published_at` and unpublishing clears it; ownership comes from the session. `PostPolicy` returns **403** for non-owners.
- **Comments:** signed-in users can comment on published posts (2–1000 characters, plain text, whitespace-only rejected); authors can delete only their own comments from the post page (owner-only form with `@csrf`, `@method('DELETE')`, confirmation prompt, and `CommentPolicy` enforcement). Comment editing is not implemented.
- **Frontend:** two Blade layouts, shared partials and components, custom 403/404 pages, responsive design, and Bootstrap 5.3.3 served locally. Progressive JavaScript only enhances forms; validation and authorization are always enforced on the server.

### Session 3 — REST API and JWT authentication

- **JWT authentication (`/api/v1/auth`)** using `php-open-source-saver/jwt-auth` v2.10.0 on a dedicated stateless `api` guard (`driver => 'jwt'`, `provider => 'users'`), with `App\Models\User` implementing `JWTSubject`. HS256 signing, 60-minute access tokens, 14-day refresh window, blacklist enabled with no grace period.
  - `POST /api/v1/auth/register` (public) — same rules as website registration, returns **201** with a token and safe user; never starts a browser session.
  - `POST /api/v1/auth/login` (public) — returns **200** with a token; wrong password and unknown email both return the identical generic **401** `Invalid email or password.`
  - `GET /api/v1/auth/me` (protected) — safe account details.
  - `POST /api/v1/auth/refresh` (protected) — returns a new token and blacklists the old one immediately.
  - `POST /api/v1/auth/logout` (protected) — blacklists the current token.
  - Token responses include `token`, `token_type: bearer`, `expires_in`, `expires_at`, and the safe `user`; password hashes and remember tokens are never returned.
- **Public API:**
  - `GET /api/v1/categories` — all categories ordered by name with published-only post counts.
  - `GET /api/v1/categories/{slug}` — one category with its paginated published posts and top-level `meta`/`links`.
  - `GET /api/v1/posts` — published posts only, paginated (default 10, max 50 per page), searchable across title and body (`search`, LIKE wildcards escaped), filterable by category slug (`category`), both filters combinable.
  - `GET /api/v1/posts/{id}` — required ID-based detail endpoint for published posts with author, category, body, reading time, comment count, and comments (oldest first). Drafts/future posts return **404** `Post not found.`; missing or non-numeric IDs return **404** `Resource not found.` (never coerced).
  - `GET /api/v1/posts/slug/{slug}` — optional slug compatibility alias returning the same `PostResource`.
- **Protected post management (Bearer JWT, owner only):**
  - `GET /api/v1/my/posts` — only the token owner's posts, including drafts and scheduled posts, paginated.
  - `POST /api/v1/posts` — create draft/published/scheduled post; author comes from the token, slug generated server-side.
  - `PUT/PATCH /api/v1/posts/{id}` — owner-only replace or partial update; ownership checked before validation (**403** for non-owners). Title changes regenerate a unique slug.
  - `DELETE /api/v1/posts/{id}` — owner-only, **204 No Content**; comments are removed by the database cascade.
  - `user_id` and `slug` inputs are ignored; authors can never be impersonated.
- **Protected comments (Bearer JWT):**
  - `POST /api/v1/posts/{id}/comments` — published posts only (**404** for drafts/future/missing before validation), JWT required, body 2–1000 characters with whitespace-only rejected, author from the JWT, returns **201** with `CommentResource`. A forged `user_id` or `post_id` is ignored. Slug alias: `POST /api/v1/posts/slug/{slug}/comments`.
  - `DELETE /api/v1/comments/{id}` — owner-only comment deletion via `CommentPolicy`; **204** with empty body on success, **401** without a valid JWT, **403** for another user's comment (including the post's author), **404** for a missing/already-deleted comment.
- **JSON conventions and error handling:** API controllers, form requests, API resources (`UserResource`, `AuthorResource`, `CategoryResource`, `PostSummaryResource`, `PostResource`, `CommentResource`), `PostPolicy`, and `CommentPolicy`; `data` wrapper on resources, paginator `meta`/`links` on lists; status codes 200, 201, 204, 401, 403, 404, 405, 422, 429, and generic 500. Every `/api/*` exception is JSON; unexpected failures return `{"message": "Server Error."}`; stack traces, SQL, file paths, and secrets are never returned even with `APP_DEBUG=true`. API 404 messages are normalised to `Post not found.` (non-public posts) or `Resource not found.` (other 404s).
- **Rate limiting:** general API 60 requests/minute (per JWT user when authenticated, otherwise per IP); login route 20/minute per IP; registration 10/minute per IP; failed logins 5 per email + IP per 60 seconds, then **429** with `Retry-After`.
- **Tests:** the full suite contains **156 tests (2,008 assertions)** — 80 API tests (18 `AuthApiTest`, 20 `PublicApiTest`, 21 `PostApiTest`, 16 `CommentApiTest`, 5 `ErrorHandlingApiTest`), 76 Session 1–2/example/unit tests (16 foundation, 16 public-site including the two new homepage pagination tests, 12 authentication, 18 post-management, 12 comment including 4 web comment-deletion tests, 1 feature example, 1 unit example).
- **API collection:** `postman/TAU-SEN305-Blog-API.postman_collection.json` and its identical copy `docs/api_collection.json` (Collection v2.1.0, **18 requests** in 7 folders, collection-level bearer auth, runtime token/ID capture, ID-based View Post and Create Comment, Delete Comment), plus `postman/TAU-SEN305-Blog-API.postman_environment.json`. Run for this project with **Newman 6.2.3**: 50 assertions, 0 failed.

### Not implemented (by design)

- Password reset, email verification, profile management, admin panel, and category management.
- Comment editing, comment pagination, rich-text editing, and image uploads (owner-only comment **deletion** is implemented).
- A custom CORS configuration or browser SPA client for the API (CORS remains at Laravel's framework defaults).
- Any work beyond the reference scope (no Session 4 work and no unrelated redesign beyond the post-audit homepage pagination correction).

## Requirements

- PHP **8.2 or newer** (developed and verified on PHP 8.4.29) with these extensions:
  `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- Composer 2.x.
- MySQL 8.x (developed and verified on MySQL 8.4.9).
- Git (for version control; not required to run the application).
- Node.js is **not required** for the application. Bootstrap 5.3.3 and the custom CSS/JS are included directly under `public/`.
- Postman, Newman, or Thunder Client in VS Code (optional) to run the API collection interactively/from the command line; the API can also be used with `curl`. On this workstation Postman is not installed and Thunder Client 3.3.0 is installed in VS Code.

## Installation

### 1. Get the project and PHP dependencies

```bash
cd tau-sen305-joel-blog
composer install
```

If the project is delivered as a Git repository, clone it into `tau-sen305-joel-blog` first, then run `composer install`.

> The skeleton's `composer setup` script also runs `npm install` and `npm run build`. Those steps are not needed; use the explicit commands in this README.

### 2. Create the environment file, application key, and JWT secret

Linux/macOS/Git Bash:

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
php artisan jwt:secret
```

`php artisan jwt:secret` generates a random `JWT_SECRET` and writes it to `.env`. If a secret already exists and must be replaced, use `php artisan jwt:secret --force`. The secret signs JWT access tokens; changing it invalidates all previously issued tokens. Never commit `.env` - it is listed in `.gitignore`. `.env.example` is included with a blank `JWT_SECRET=` placeholder.

### 3. Create the MySQL databases and application user

Log in to MySQL as an administrator and run the following, replacing the password with your own strong local password:

```sql
CREATE DATABASE tau_sen305_joel_blog
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE tau_sen305_joel_blog_testing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER 'tau_sen305_joel'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-strong-password';
CREATE USER 'tau_sen305_joel'@'localhost' IDENTIFIED BY 'replace-with-a-strong-password';

GRANT ALL PRIVILEGES ON tau_sen305_joel_blog.* TO 'tau_sen305_joel'@'127.0.0.1';
GRANT ALL PRIVILEGES ON tau_sen305_joel_blog.* TO 'tau_sen305_joel'@'localhost';
GRANT ALL PRIVILEGES ON tau_sen305_joel_blog_testing.* TO 'tau_sen305_joel'@'127.0.0.1';
GRANT ALL PRIVILEGES ON tau_sen305_joel_blog_testing.* TO 'tau_sen305_joel'@'localhost';

FLUSH PRIVILEGES;
```

`tau_sen305_joel_blog` is the application database. `tau_sen305_joel_blog_testing` is used only by the automated tests configured in `phpunit.xml`; that file sets the testing database name with `force="true"` so a cached or inherited configuration cannot redirect tests to the main database. The `tau_sen305_joel` account has privileges **only** on these two databases.

### 4. Configure `.env`

The relevant sections of `.env` should look like this:

```dotenv
APP_NAME="TAU-SEN 305 Blog"
APP_ENV=local
APP_KEY=base64:generated-by-artisan
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Africa/Lagos

# Generated locally with: php artisan jwt:secret
JWT_SECRET=generated-by-artisan

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tau_sen305_joel_blog
DB_USERNAME=tau_sen305_joel
DB_PASSWORD=your-strong-password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Only `.env.example` (without real credentials or a real JWT secret) is part of the project files. The website uses Laravel's `web` session guard and the API uses the `api` JWT guard.

Optional JWT tuning variables are read by `config/jwt.php` with defaults suitable for this project: `JWT_TTL=60` (minutes), `JWT_REFRESH_TTL=20160` (minutes), `JWT_ALGO=HS256`, `JWT_BLACKLIST_ENABLED=true`, `JWT_BLACKLIST_GRACE_PERIOD=0`.

### 5. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

To rebuild the schema and reseed from scratch during development:

```bash
php artisan migrate:fresh --seed
```

The seeders are repeat-safe, so `php artisan db:seed` can be run again without creating duplicate rows. On a clean database, seeding produces **6 users, 8 categories, 18 posts (14 published, 4 drafts), and 36 comments**. Never run `migrate:fresh` against a database whose data you need to keep.

## Running the application

```bash
php artisan serve
```

Open <http://localhost:8000>. With the seeders applied, the TAU-SEN 305 Blog homepage loads with paginated published posts (six per page), featured categories, and live statistics. Use the pagination links or `/?page=2` to view later pages.

Seeded demo authors use the local development password `password` (for example `adaeze.okafor@example.com`). These accounts are for local demonstration only; never reuse that password outside local development. The same demo account can be used to obtain a JWT through `POST /api/v1/auth/login`.

If `php artisan serve` reports `Failed to listen on 127.0.0.1:8000` inside a restricted or non-interactive shell (for example an automation sandbox), start PHP's built-in server directly with Laravel's router script:

```bash
php -S 127.0.0.1:8000 -t public
```

### Health check

```bash
curl http://localhost:8000/api/health
```

Expected JSON:

```json
{"application":"TAU-SEN 305 Blog","status":"ok"}
```

The Laravel health check is also available at `/up`.

## REST API overview

- **Base URL:** `http://localhost:8000/api/v1` (the health endpoint stays at `/api/health`).
- **Format:** JSON request bodies (`Content-Type: application/json`) and JSON responses (`Accept: application/json`). Responses wrap resources in `data`; list endpoints add `meta` and `links`.
- **Authentication:** send `Authorization: Bearer <TOKEN>` on protected routes. Tokens come from `POST /api/v1/auth/register` or `POST /api/v1/auth/login`. Tokens expire after 60 minutes; refresh replaces and blacklists the old token, and logout blacklists the current token. The API is stateless: browser sessions and CSRF tokens are not used for `/api/v1`, and API tokens do not grant access to the website dashboard.
- **Full reference:** `docs/api.md` documents every parameter, request body, success and error example, status code, pagination, ownership rule, rate limit, and collection usage.

| Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | Public | Health check (Session 1, unchanged) |
| POST | `/api/v1/auth/register` | Public (10/min per IP) | Create account and receive a JWT (201) |
| POST | `/api/v1/auth/login` | Public (20/min per IP; 5 failed attempts per email + IP) | Exchange credentials for a JWT (200) |
| GET | `/api/v1/auth/me` | Bearer JWT | Current account details |
| POST | `/api/v1/auth/refresh` | Bearer JWT | New token; old token blacklisted |
| POST | `/api/v1/auth/logout` | Bearer JWT | Blacklist the current token |
| GET | `/api/v1/categories` | Public | Categories with published-post counts |
| GET | `/api/v1/categories/{slug}` | Public | Category with paginated published posts |
| GET | `/api/v1/posts` | Public | Paginated published posts; `search`, `category`, `page`, `per_page` |
| GET | `/api/v1/posts/{id}` | Public | Required ID-based published post detail with comments; drafts/future/missing/non-numeric → 404 |
| GET | `/api/v1/posts/slug/{slug}` | Public | Compatibility alias: same published post detail, resolved by slug |
| GET | `/api/v1/my/posts` | Bearer JWT | Token owner's own posts, including drafts |
| POST | `/api/v1/posts` | Bearer JWT | Create a post owned by the token owner (201) |
| PUT, PATCH | `/api/v1/posts/{id}` | Bearer JWT + owner | Replace or partially update a post (403 for non-owners) |
| DELETE | `/api/v1/posts/{id}` | Bearer JWT + owner | Delete a post and its comments (204) |
| POST | `/api/v1/posts/{id}/comments` | Bearer JWT | Required ID-based comment creation on a published post (201); author from JWT |
| POST | `/api/v1/posts/slug/{slug}/comments` | Bearer JWT | Compatibility alias: comment creation by post slug (201) |
| DELETE | `/api/v1/comments/{id}` | Bearer JWT + comment author | Delete own comment (204); another user's comment → 403; missing → 404 |

Quick example (using numeric post and comment IDs):

```bash
# Log in and copy data.token from the response
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"adaeze.okafor@example.com","password":"password"}'

# Public ID-based post detail (ID 1 in the seeded database)
curl -s http://localhost:8000/api/v1/posts/1 -H "Accept: application/json"

# Create a comment as the token owner
curl -s -X POST http://localhost:8000/api/v1/posts/1/comments \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"body":"A comment added through the API."}'

# Delete your own comment (204 No Content)
curl -s -o /dev/null -w "%{http_code}\n" -X DELETE http://localhost:8000/api/v1/comments/<COMMENT_ID> \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

Pagination parameters on `GET /api/v1/posts`, `GET /api/v1/categories/{slug}`, and `GET /api/v1/my/posts`: `page` (integer ≥ 1, default 1) and `per_page` (integer 1–50, default 10). Invalid parameters return **422**.

## JWT configuration

- **Package:** `php-open-source-saver/jwt-auth` **v2.10.0** (`composer.json`: `"php-open-source-saver/jwt-auth": "^2.10"`). `tymon/jwt-auth` is not installed.
- **`config/auth.php`:** the default guard remains `web` (`session`, provider `users`). An additional `api` guard uses `driver => 'jwt'` and the existing `users` Eloquent provider.
- **`config/jwt.php`:** published from the package and kept at defaults — `secret => env('JWT_SECRET')`, `ttl` 60 minutes, `refresh_ttl` 20160 minutes (14 days), `algo` HS256, `blacklist_enabled` true, `blacklist_grace_period` 0 minutes. Blacklisted tokens are stored through the package's `Illuminate` cache storage provider in the configured cache store (`cache` table locally with `CACHE_STORE=database`).
- **`JWT_SECRET`:** generated with `php artisan jwt:secret`, stored only in the ignored `.env`; `.env.example` has a blank `JWT_SECRET=`. The secret is never exposed by the API or written into documentation.
- **`App\Models\User`:** implements `PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject` (`getJWTIdentifier()` returns the primary key; `getJWTCustomClaims()` returns `[]`). Existing `$fillable`, `$hidden`, `hashed` cast, and relationships are unchanged.
- **`routes/api.php`:** the health endpoint is unchanged; all `/api/v1` routes are inside `throttle:api`; protected routes use the `auth:api` middleware.
- **Rate limiters (`AppServiceProvider`):** `api` 60/minute (JWT user id when authenticated, otherwise IP), `api-login` 20/minute per IP, `api-register` 10/minute per IP, and a failed-login limiter of 5 attempts per 60 seconds per email + IP inside `App\Http\Requests\Api\V1\LoginRequest`.
- **Errors (`bootstrap/app.php`):** every `api/*` exception renders JSON. HTTP exceptions return a short `{"message": "..."}` with their original status and headers; unexpected exceptions return `{"message": "Server Error."}` (500). No stack traces, exception classes, SQL, file paths, or secrets are returned, even with `APP_DEBUG=true`.

## Web routes

| Method | URI | Name | Access |
| --- | --- | --- | --- |
| GET | `/` | `home` | Public (paginated published posts, 6 per page) |
| GET | `/posts` | `posts.index` | Public (search + category filter, 6 per page) |
| GET | `/posts/{post:slug}` | `posts.show` | Public, published posts only (404 otherwise) |
| GET | `/categories` | `categories.index` | Public |
| GET | `/categories/{category:slug}` | `categories.show` | Public (published posts, 6 per page) |
| GET | `/register` | `register` | Guest only |
| POST | `/register` | `register.store` | Guest only |
| GET | `/login` | `login` | Guest only |
| POST | `/login` | `login.store` | Guest only |
| POST | `/logout` | `logout` | Signed-in |
| GET | `/dashboard` | `dashboard` | Signed-in |
| GET | `/dashboard/posts` | `dashboard.posts.index` | Signed-in (own posts, 8 per page) |
| GET | `/dashboard/posts/create` | `dashboard.posts.create` | Signed-in |
| POST | `/dashboard/posts` | `dashboard.posts.store` | Signed-in |
| GET | `/dashboard/posts/{post}/edit` | `dashboard.posts.edit` | Signed-in + owner |
| PUT, PATCH | `/dashboard/posts/{post}` | `dashboard.posts.update` | Signed-in + owner |
| DELETE | `/dashboard/posts/{post}` | `dashboard.posts.destroy` | Signed-in + owner |
| POST | `/posts/{post:slug}/comments` | `comments.store` | Signed-in, published posts only |
| DELETE | `/comments/{comment}` | `comments.destroy` | Signed-in + comment author (submitted as POST with `_method=DELETE`, `@csrf`, and confirmation prompt) |

`php artisan route:list --except-vendor` reports **37 routes** in total: 19 web routes, `GET /api/health`, and 17 `/api/v1` routes.

## Authentication and authorization

### Website (session-based)

- **Session-based web authentication** uses Laravel's `web` guard and database session driver: registration, login (with optional "remember me"), and logout.
- **Registration** validates a trimmed name, a lowercased unique email, and a confirmed password of at least 8 characters containing letters and numbers. New users are signed in, the session is regenerated, and they are redirected to the dashboard.
- **Login throttling** allows 5 failed attempts per email + IP address before a 60-second lockout; failed credentials return a generic message on the email field.
- **Logout** invalidates the session and regenerates the CSRF token.
- **Ownership:** `PostPolicy` allows `view`, `update`, and `delete` only when `$user->id === $post->user_id`; the dashboard post controller uses `Gate::authorize()`, so another signed-in user receives **403**. `CommentPolicy` allows `delete` only for the comment's author; non-owners get the error flash `You can only delete your own comments.` and the comment is retained.
- **Mass assignment:** post forms accept only `title`, `category_id`, `body`, and `status`; the author comes from the session and slugs are generated on the server.
- **Draft privacy:** public queries use the `published()` scope, and single-post and comment routes re-check `isPublished()` and return 404 for drafts or future-dated posts.
- **CSRF and validation:** every state-changing form carries `@csrf`; the comment delete form also sends `@method('DELETE')` and confirms through `data-confirm` in `public/js/app.js`; validation runs in form requests on the server; comments are limited to 2–1000 characters and posts to 10–50,000 characters.

### REST API (JWT)

- **Guard separation:** protected API routes use `auth:api` only. A browser session cookie does not authenticate API calls, and API registration/login do not start a browser session.
- **Ownership:** the post author is always the JWT user; `user_id` and `slug` inputs are ignored. `UpdatePostRequest::authorize()` and `MyPostController` use `PostPolicy`/`Gate::forUser()` to return **403** for non-owners before validation. `/api/v1/my/posts` is scoped to the token owner, and drafts are never exposed on public routes or comment routes. `CommentPolicy::delete()` checks the JWT user against the comment's `user_id`; the API `CommentController@destroy` returns **403** for another user's comment (including the post's author).
- **ID-based public routes:** `GET /api/v1/posts/{post}` and `POST /api/v1/posts/{post}/comments` use the numeric post ID. `Post::resolveRouteBinding()` rejects non-digit values for the ID binding, so `1abc` returns **404** instead of being coerced to post `1`; `whereNumber()` constrains the comment routes. Slug compatibility lives on separate `/api/v1/posts/slug/...` routes.
- **Token invalidation:** logout and refresh blacklist the token used; with a zero grace period the old token is rejected immediately. Missing, malformed, expired, and blacklisted tokens return **401**.
- **No enumeration:** login returns the identical generic 401 for unknown email and wrong password.
- **Safe output:** `UserResource` exposes only `id`, `name`, `email`, `email_verified_at`, `created_at`; `AuthorResource` exposes only `id` and `name`; password hashes and remember tokens are never serialized.

## API collection, Newman, and evidence

| File | Description |
| --- | --- |
| `docs/api_collection.json` | Importable Postman Collection v2.1.0 — identical copy of the `postman/` collection. **18 requests** in 7 folders. No real secrets. |
| `postman/TAU-SEN305-Blog-API.postman_collection.json` | Maintained source collection with the same content: System (Health Check), Authentication (Register, Login, Get Current User, Refresh Token), Categories (List Categories, View Category), Posts (List Posts, Search Posts, Filter Posts by Category, View Post by `{{post_id}}`), Comments (Create Comment on `{{post_id}}`, Delete Comment `DELETE /api/v1/comments/{{comment_id}}`), My Posts (My Posts, Create Post, Update Post, Delete Post), Session (Logout). |
| `postman/TAU-SEN305-Blog-API.postman_environment.json` | Optional local environment `TAU-SEN305 Blog API - Local` with `base_url = http://localhost:8000`, blank `jwt_token` and ID/slug variables, and demo/test input values. |

- **Validation:** both collection copies are byte-identical and valid JSON/Collection v2.1.0 with all variables declared; the environment is valid.
- **Actual Newman run for this project:** `newman run docs/api_collection.json -e postman/TAU-SEN305-Blog-API.postman_environment.json --env-var base_url=http://127.0.0.1:8000` against the pinned local server. Newman 6.2.3 executed **21 HTTP requests** (the 18 collection requests plus script-driven verification calls), 18 test-scripts, 1 pre-request script, and **50 assertions with 0 failures** in 18.6s. The run registered a disposable tester user in `tau_sen305_joel_blog_testing`; the testing database was reset/re-seeded to baseline afterwards. `tau_sen305_joel_blog` was not touched.
- **API screenshots are from a local live HTTP evidence console — not Postman or Thunder Client.** 16 PNGs in `screenshots/api/` were rendered from a temporary local HTML evidence page populated with the genuine HTTP request/response JSON recorded immediately beforehand from this running project (against the testing database). JWTs and password fields are masked in the evidence view. Postman is not installed; Thunder Client 3.3.0 is installed as a VS Code extension, but genuine Thunder Client captures were not completed, so the existing real-HTTP console captures are retained and labelled accurately. Nothing is presented as a Postman or Thunder Client screenshot.
- **Web screenshots** are 18 fresh full-page captures from the running application via headless Chrome 159 (desktop 1440-wide and mobile 390-wide viewports; 0px horizontal overflow on every page). The desktop and mobile homepage screenshots were refreshed after the pagination correction (now 1440×2530 and 390×5071).
- Full details, dimensions, capture method, and file descriptions are in [`screenshots/README.md`](screenshots/README.md).

## Testing

The test suite uses the dedicated MySQL database `tau_sen305_joel_blog_testing` (configured in `phpunit.xml` with `force="true"`) with the `array` cache store and the database credentials from `.env`. Make sure MySQL is running and the test database exists before running tests. The tests use `RefreshDatabase`, so that database is wiped and rebuilt on every run — never point it at real data. The application database `tau_sen305_joel_blog` is never touched by the tests.

```bash
php artisan test
```

Latest verified result for this project: **156 tests passed (2008 assertions)** in **33.45s** (final post-correction run; 0 failed) — 80 API tests plus 76 Session 1-2/example/unit tests:

| Test file | Tests |
| --- | --- |
| `tests/Feature/Api/AuthApiTest.php` | 18 |
| `tests/Feature/Api/PublicApiTest.php` | 20 |
| `tests/Feature/Api/PostApiTest.php` | 21 |
| `tests/Feature/Api/CommentApiTest.php` | 16 |
| `tests/Feature/Api/ErrorHandlingApiTest.php` | 5 |
| `tests/Feature/BlogFoundationTest.php` | 16 |
| `tests/Feature/PublicSiteTest.php` | 16 |
| `tests/Feature/AuthTest.php` | 12 |
| `tests/Feature/PostManagementTest.php` | 18 |
| `tests/Feature/CommentTest.php` | 12 |
| `tests/Feature/ExampleTest.php` | 1 |
| `tests/Unit/ExampleTest.php` | 1 |
| **Total** | **156** |

After running the tests, rebuild and re-seed the testing database before a manual demo against it:

```powershell
$env:DB_DATABASE = 'tau_sen305_joel_blog_testing'
php artisan migrate:fresh --seed --force
Remove-Item Env:DB_DATABASE
```

Always confirm the resolved database name before any destructive command.

Other useful checks:

```bash
php artisan about
php artisan route:list --except-vendor
php artisan migrate:status
php vendor/bin/pint --test
composer validate --no-check-publish
composer audit
```

## Database design

The schema is the Session 1 schema unchanged; Sessions 2 and 3 added **no migrations and no schema changes**. The full design is in [`docs/database-design.md`](docs/database-design.md).

| Table | Key columns | Notes |
| --- | --- | --- |
| `users` | `id`, `name`, `email` (unique), `email_verified_at`, `password`, `remember_token`, timestamps | Standard Laravel `users` table. `password` is stored through the `hashed` cast. |
| `categories` | `id`, `name` (unique), `slug` (unique), timestamps | Slug is the stable public identifier for a category. |
| `posts` | `id`, `user_id`, `category_id`, `title`, `slug` (unique), `body` (LONGTEXT), `status` (`draft`/`published`, default `draft`), `published_at` (nullable), timestamps | Index on `(status, published_at)` supports published-post listings. |
| `comments` | `id`, `post_id`, `user_id`, `body` (TEXT), timestamps | Each comment belongs to one post and one user. |

Laravel also creates its standard framework tables: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `migrations`.

### Foreign keys and delete behaviour

| Relationship | On delete | Reason |
| --- | --- | --- |
| `posts.user_id` → `users.id` | Cascade | Deleting an author removes that author's posts (and comments on them). |
| `posts.category_id` → `categories.id` | Restrict | A category that still has posts cannot be deleted accidentally. |
| `comments.post_id` → `posts.id` | Cascade | Deleting a post removes its comments. |
| `comments.user_id` → `users.id` | Cascade | Comments are removed when their author is deleted. |

All four foreign keys are enforced by MySQL InnoDB. The database-isolation checks confirmed that `tau_sen305_joel` cannot read other databases (for example, `SELECT` on the reference project's database returns `ERROR 1142 ... SELECT command denied`).

### Seeded data

`php artisan db:seed` runs `CategorySeeder`, `UserSeeder`, `PostSeeder`, `CommentSeeder` in that order. The seeders are idempotent and keyed on stable unique values, so re-running `db:seed` leaves counts and primary-key IDs unchanged.

| Table | Records | Details |
| --- | --- | --- |
| `users` | 6 | Fictional authors with verified `@example.com` addresses. Development password for every seeded account: `password` (bcrypt hash). Local demonstration only. |
| `categories` | 8 | Technology, Education, Career Development, Research & Innovation, Campus Life, Health & Wellness, Business & Entrepreneurship, Culture & Arts. |
| `posts` | 18 | 14 published posts with past `published_at` dates and 4 drafts with `published_at = null`. All 6 authors and all 8 categories are represented. |
| `comments` | 36 | Comments on the 14 published posts only (2–3 per post); no user comments on their own post. |

## Project structure

```text
app/
  Enums/PostStatus.php
  Models/User.php, Category.php, Post.php, Comment.php
  Policies/PostPolicy.php                 Owner-only view/update/delete policy
  Policies/CommentPolicy.php              Owner-only comment deletion policy
  Providers/AppServiceProvider.php        Policy registration, auth redirects, API rate limiters
  Http/Controllers/
    Controller.php
    HomeController.php                    Public paginated homepage (6 posts per page)
    PostController.php                    Public post listing and single post
    CategoryController.php                Category directory and category posts
    DashboardController.php               Author dashboard statistics
    CommentController.php                 Store and delete own comments (website)
    Auth/RegisteredUserController.php     Registration (website)
    Auth/AuthenticatedSessionController.php  Login and logout (website)
    Dashboard/PostController.php          Author post listing and CRUD (website)
    Api/V1/AuthController.php             JWT register/login/me/refresh/logout
    Api/V1/CategoryController.php         Public API categories
    Api/V1/PostController.php             Public API post listing and detail
    Api/V1/MyPostController.php           API owner post listing, create, update, delete
    Api/V1/CommentController.php          API comment creation and owner-only deletion
  Http/Requests/
    StorePostRequest.php, UpdatePostRequest.php, StoreCommentRequest.php   Website rules reused by the API
    Auth/RegisterRequest.php, Auth/LoginRequest.php
    Api/V1/LoginRequest.php, PaginationRequest.php, ListPostsRequest.php
    Api/V1/StorePostRequest.php, UpdatePostRequest.php, StoreCommentRequest.php
  Http/Resources/
    UserResource.php, AuthorResource.php, CategoryResource.php
    PostSummaryResource.php, PostResource.php, CommentResource.php
bootstrap/app.php                         API JSON exception rendering
config/
  auth.php                                web (session) + api (jwt) guards
  jwt.php                                 Published JWT configuration
public/
  assets/bootstrap/                       bootstrap.min.css, bootstrap.bundle.min.js (Bootstrap 5.3.3)
  css/app.css                             Editorial theme and responsive styles
  js/app.js                               Delete confirmation and character counter
resources/views/                          Blade layouts, partials, components and pages
database/
  factories/                              CategoryFactory, UserFactory, PostFactory, CommentFactory
  migrations/                             users, cache, jobs, categories, posts, comments
  seeders/                                DatabaseSeeder + four repeat-safe model seeders
routes/
  api.php                                 /api/health + /api/v1 JWT API routes
  web.php                                 19 web routes
  console.php                             Artisan closures
postman/
  TAU-SEN305-Blog-API.postman_collection.json   18-request API collection
  TAU-SEN305-Blog-API.postman_environment.json  Optional local environment template
docs/
  api_collection.json                     Required importable Postman collection (exact copy of the postman/ collection)
  database-design.md                      Schema, delete rules, models, seeders and factories
  session-1.md                            Foundation implementation and verification record
  session-2.md                            Web application features, routes, security, tests and screenshots
  session-3.md                            REST API implementation, isolation incident, live verification and evidence record
  api.md                                  REST API reference and collection instructions
  requirements-traceability.md            Lecturer requirement-to-implementation/evidence/status matrix
screenshots/
  README.md                               Screenshot index, capture method and naming guide
  s2-*.png                                18 web interface screenshots from this project
  api/s3-api-*.png                        16 API evidence captures from the local live HTTP evidence console
tests/
  Feature/Api/ApiTestCase.php             Shared JWT test base (guard reset, loginToken helper)
  Feature/Api/AuthApiTest.php, PublicApiTest.php, PostApiTest.php, CommentApiTest.php, ErrorHandlingApiTest.php
  Feature/BlogFoundationTest.php, PublicSiteTest.php, AuthTest.php, PostManagementTest.php, CommentTest.php
  Feature/ExampleTest.php, Unit/ExampleTest.php
```

`.env.example` contains a blank `JWT_SECRET=` placeholder with a comment showing the generation command. No real secret, `.env` file, or `vendor/` content is part of the tracked source; `.gitignore` excludes `.env` and `/vendor` so they remain untracked. No placeholder controllers, requests, resources, or policies exist.

## Local Windows workstation note

On the workstation used for this build, PHP 8.4.29, Composer 2.11.4, and MySQL 8.4.9 are installed under the user profile at `%LOCALAPPDATA%\Programs\TAU-SEN305` (not system-wide) with convenience wrappers in its `bin` folder. For the current PowerShell session only:

```powershell
$tools = "$env:LOCALAPPDATA\Programs\TAU-SEN305\bin"
$env:Path = "$tools;$env:Path"

# Start MySQL after a Windows restart (it runs as a user process, not a Windows service)
& "$tools\mysql-start.cmd"
```

These machine-specific paths are not required on another computer; standard `php`, `composer`, and `mysql` commands work when those tools are on `PATH`.

## Git and local-only status

- **Local Git repository:** branch `main`, with the repository-local identity `Joel Olubusoro <sunnytimothy232@gmail.com>`; the global Git configuration was not modified. The original seven component commits were followed by genuine commits for the homepage pagination correction, documentation corrections and requirements traceability (see `git log --oneline` for exact commits). No earlier dates or copied commit history were invented.
- **Local-only project:** per the assignment instruction, no Git remote is configured and nothing was pushed, uploaded, published or deployed. No GitHub repository, credentials or online publishing step is required or included.
- `.gitignore` excludes `.env`, other `.env.*` files except `.env.example`, `/vendor`, `/node_modules`, logs, caches (including `.phpunit.result.cache`), local SQLite files, temporary files, and build output. `.env.example` and `composer.lock` are tracked. The JWT secret and database password exist only in the ignored `.env`.

## Known limitations and notes

- **Template-based implementation:** core code and tests come from the reference project described above; Joel's work in this build includes personalisation, fresh environment/databases, verification, evidence generation, the post-audit homepage pagination correction, and the requirements traceability record. This is disclosed rather than presenting the reused code as independently written.
- **Local-only Git:** the repository has no remote; nothing was pushed or published, in line with the assignment instruction.
- **General API rate limit (60/min):** verified by feature tests (`test_general_api_rate_limit_is_applied`, `test_general_api_rate_limit_responses_are_clean_json_with_headers`) and by live rate-limit headers in the reference record; the 71-check live matrix did not separately drive 61 requests to observe a live 429 for the general limiter. Failed-login and registration limits are covered by tests.
- **API evidence screenshots limitation:** the 16 files in `screenshots/api/` are real-HTTP captures rendered by a temporary local evidence console, **not Postman or Thunder Client screenshots**. Postman is not installed. Thunder Client 3.3.0 is installed in VS Code, but genuine Thunder Client screenshots were not completed in this pass, so the console captures are retained and labelled accurately; JWTs and password fields are masked. This is the one evidence limitation recorded in `docs/requirements-traceability.md`.
- **Screenshots and checks were run against the testing database**, not the application database. The application database holds the seeded baseline (6 users, 8 categories, 18 posts, 36 comments).
- **`php artisan serve` in the automation sandbox** could not always bind; the documented `php -S 127.0.0.1:8000 -t public` command and a temporary auto-prepend helper (outside the repository) that pins the runtime to the testing database were used for live evidence.
- **Not implemented:** password reset, email verification, profile management, admin panel, category management, comment editing/pagination, rich text, image uploads, custom CORS/SPA client, and deployment configuration.

## Session summary

| Session | Scope | State in this project |
| --- | --- | --- |
| 1 | Laravel foundation, MySQL schema, models, relationships, factories, seeders, API routing setup | Implemented in the reused template; verified on Joel's environment (`docs/session-1.md`) |
| 2 | Blade + Bootstrap interface, vanilla JavaScript, session authentication, dashboard, post CRUD with ownership, comments (including owner comment deletion) | Implemented in the reused template; homepage pagination corrected post-audit; verified with 156 tests (including live-checked pagination) and 18 fresh screenshots (`docs/session-2.md`) |
| 3 | REST API under `/api/v1` with `php-open-source-saver/jwt-auth`, API tests, Postman/Newman collection, API documentation | Implemented in the reused template; verified with 156 tests, 71/71 live API matrix, Newman 50 assertions, and 16 real-HTTP console evidence captures (not Postman/Thunder Client; documented limitation) (`docs/session-3.md`, `docs/api.md`) |
| 4+ | Beyond reference scope | Not started; not part of the approved scope |
