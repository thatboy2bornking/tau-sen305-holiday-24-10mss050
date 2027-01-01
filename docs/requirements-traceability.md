# Requirements Traceability Matrix

- **Course:** TAU-SEN 305 — Advanced Web Application Development
- **Project:** Multi-User Blog, Categories & Comments Platform with a REST API secured by JWT
- **Student:** Joel Olubusoro Igbekele
- **Matric number:** `24/10MSS050`
- **Project folder:** `tau-sen305-joel-blog`
- **Record date:** 1 January 2027
- **Scope:** Every lecturer requirement from Session 1 (Laravel foundation and database), Session 2 (Blade/Bootstrap website), Session 3 (REST API and JWT), and the final correction/verification checklist, mapped to its implementation, evidence, and honest status.

## Status legend

| Status | Meaning |
| --- | --- |
| **COMPLETED** | Implemented in the project and verified by the stated evidence. |
| **PARTIALLY COMPLETED** | Implementation or alternative evidence exists, but the exact required evidence/verification is incomplete. |
| **NOT COMPLETED** | Not implemented, or intentionally excluded and not claimed. |

**Implementation attribution:** the core application code, tests, collection, and documentation structure were reused from the reference template disclosed in `README.md`. The project-local work was personalisation, fresh databases/environment, verification and evidence, the post-audit homepage pagination correction, and this traceability record. Status below refers to whether the requirement is satisfied in this project, not to who authored the code.

## 1. Session 1 — Laravel foundation and database

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 1.1 | Laravel application on the required stack (Laravel 12, PHP 8.4, MySQL 8.4, Blade, Bootstrap 5, vanilla JavaScript, Eloquent, Composer) without React/Vue/Next | `composer.json`, `package.json`-free asset setup, local Bootstrap 5.3.3 and `public/js/app.js` | `README.md` (Technology stack), `docs/session-1.md`, `composer validate` passes | COMPLETED |
| 1.2 | Local PHP/Composer/MySQL/Laravel working and verified | Installed under `%LOCALAPPDATA%\Programs\TAU-SEN305`; project configured with project-local `.env` | `docs/session-1.md`, live runs in this project, `php artisan about`/route/test runs | COMPLETED |
| 1.3 | `users` table with id, name, unique email, password, remember_token, timestamps, standard Laravel auth compatibility | `0001_01_01_000000_create_users_table.php` | `tests/Feature/BlogFoundationTest.php`, `docs/database-design.md` | COMPLETED |
| 1.4 | `categories` table with id, required name, unique URL-friendly slug, timestamps; duplicate prevention | `2026_12_28_000001_create_categories_table.php`; `Category` model slug handling | `BlogFoundationTest` (constraints, slugs), database-design | COMPLETED |
| 1.5 | `posts` table with id, `user_id`, `category_id`, title, unique slug, long body, status draft/published only, nullable `published_at`, timestamps, indexes and foreign keys | `2026_12_28_000002_create_posts_table.php`; `PostStatus` enum; `longtext` body; composite `(status, published_at)` index | `BlogFoundationTest`, direct schema inspection in `docs/database-design.md` | COMPLETED |
| 1.6 | `comments` table with id, `post_id`, `user_id`, required body, timestamps, foreign keys; comments deleted safely when post is deleted | `2026_12_28_000003_create_comments_table.php`; `comments.post_id` and `comments.user_id` `ON DELETE CASCADE` | `BlogFoundationTest` (cascade/constraint tests), database-design | COMPLETED |
| 1.7 | Sensible user foreign-key delete policy preserving integrity and explained | `posts.user_id` CASCADE; `comments.user_id` CASCADE; `posts.category_id` RESTRICT; documented rationale | `docs/database-design.md` section 3; `BlogFoundationTest` | COMPLETED |
| 1.8 | Migrations in proper order, no duplicates, rollback works, fresh migration tested | Four app tables plus Laravel framework tables; migrations use `up`/`down` | `migrate:fresh --seed` run on testing DB; `BlogFoundationTest` refreshes schema; fresh migration verified in Session 1 record | COMPLETED |
| 1.9 | Eloquent models `User`, `Category`, `Post`, `Comment` with all relationships (`User` hasMany posts/comments; `Category` hasMany posts; `Post` belongsTo user/category, hasMany comments; `Comment` belongsTo user/post) | `app/Models/*.php` | `tests/Feature/BlogFoundationTest.php` (relationship tests), `docs/database-design.md` | COMPLETED |
| 1.10 | Mass-assignment protection, `published_at` date casting, status handling, published/draft scopes, consistent naming/defaults | `$fillable`, `$casts`, `PostStatus` cast/enum, `scopePublished()`, `scopeDraft()` | `BlogFoundationTest`, `docs/database-design.md` | COMPLETED |
| 1.11 | Factories and seeders with realistic data; at least 5 categories, 5 users, 15 posts, 20 comments; published and draft posts; multiple authors/categories; comments on some posts; rerunnable without duplicates | `database/factories/*`, `database/seeders/*`; seeded baseline is 8 categories, 6 users, 18 posts (14 published, 4 drafts), 36 comments | Baseline counts verified directly in both databases; `BlogFoundationTest` seeder tests | COMPLETED |
| 1.12 | Password hashing, unique emails/slugs, valid foreign keys | Laravel hashed cast; unique indexes; MySQL foreign keys | `BlogFoundationTest`, database-design | COMPLETED |
| 1.13 | User model ready for Laravel auth and future JWT; no fake JWT in Session 1 | Standard `Authenticatable` user; `JWTSubject` implemented in Session 3 | `docs/session-1.md`, `docs/session-3.md` | COMPLETED |
| 1.14 | Project structure prepared for API (`Models`, `Controllers`, `Requests`, `Resources`, `Policies`, `migrations`, `factories`, `seeders`, `routes/web.php`, `routes/api.php`, `docs/`, `screenshots/`, `README.md`) | Directories and files exist in the final project | Repository tree; `README.md` Project structure | COMPLETED |
| 1.15 | `GET /api/health` present and unchanged | Closure in `routes/api.php` returning application/status JSON | `BlogFoundationTest`, `PublicApiTest`, live API matrix | COMPLETED |
| 1.16 | README with project/course/student details, stack/versions, setup, DB/migration/seeder/server instructions, no secrets | `README.md` (Joel Olubusoro Igbekele, `24/10MSS050`) | `README.md`; final `.env.example` and Git checks | COMPLETED |
| 1.17 | Git initialised, `.env`/`vendor`/`node_modules` never committed, meaningful incremental commits; no remote/push without authorisation | Local repo on `main`, repository-local identity, no remote configured, `.gitignore` verified | `git log`, `git status`, `git remote -v`, `git ls-files` checks; final report section I/J | COMPLETED (local-only by instruction) |
| 1.18 | Foundation verified: fresh migrations, seeders, tables, counts, relationships, constraints, hashing, rollback, tests, route list, server responds | Foundation checks recorded in Session 1; later re-verified by ongoing test suite and live runs | `docs/session-1.md`; final 156-test run; `route:list` 37 routes | COMPLETED |

## 2. Session 2 — Blog website (Blade, Bootstrap 5, vanilla JavaScript)

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 2.1 | Professional visual design: Bootstrap 5, clean modern layout, typography, cards, shadows, colour system, responsive navigation, forms and tables usable on small screens | `public/css/app.css` editorial theme; local Bootstrap 5.3.3; responsive navbar and layouts | 18 fresh web screenshots; mobile captures at 390px show 0px horizontal overflow; `docs/session-2.md` | COMPLETED |
| 2.2 | Reusable Blade layouts/components (layout, navbar, footer, alerts, post card, pagination, validation display) | `layouts/`, `partials/`, `components/{alert,avatar,post-card,pagination,form-error,empty-state}.blade.php` | `docs/session-2.md` section 5; views in repository | COMPLETED |
| 2.3 | Homepage `/`: navbar, hero/introduction, latest published posts, featured categories, cards with title/category/author/date/excerpt/read link, **pagination or clear link to browse more**, footer | `HomeController@index` uses `Post::published()->paginate(6)->withQueryString()`; `home.blade.php` renders `<x-pagination>`; hero featured post is current page's first post; drafts/future excluded; empty state present | Two added `PublicSiteTest` cases (six per page, page 2 different, drafts/future hidden, pagination links, empty state); live `GET /` and `GET /?page=2` returned 200 with six cards and pagination; refreshed `s2-home-page.png` / `s2-home-mobile.png` | COMPLETED |
| 2.4 | All blog posts `/posts`: cards with title/category/author/date/excerpt/read link; search; category filter; pagination | `PostController@index`, `posts/index.blade.php`; six per page with `withQueryString()`; combined search + category filter; escaped LIKE wildcards | `PublicSiteTest` (listing/search/filter/pagination); `s2-posts-index.png`, `s2-posts-page-2.png`, `s2-search-filter.png` | COMPLETED |
| 2.5 | Single blog post page: title, category, author info, publication date, full body, comments section, comment form for signed-in users, auth prompt for guests | `PostController@show`, `posts/show.blade.php`; published-only 404; eager loads; related posts; guest prompt | `PublicSiteTest`, `CommentTest`; `s2-post-detail-guest.png`, `s2-post-detail-auth.png` | COMPLETED |
| 2.6 | Categories directory and per-category posts | `CategoryController@index/show`; published post counts; paginated category listings; empty/404 states | `PublicSiteTest`; `s2-categories.png`, `s2-category-posts.png` | COMPLETED |
| 2.7 | Web authentication: registration, login, logout, validation, hashing, session regeneration/invalidation, CSRF, messages, redirects | `Auth\RegisteredUserController`, `Auth\AuthenticatedSessionController`, form requests, routes with `guest`/`auth` middleware | `tests/Feature/AuthTest.php` (12 tests); `s2-login.png`, `s2-register-validation.png` | COMPLETED |
| 2.8 | Registration fields: name, email, password, confirmation; unique email; password rules; no plaintext | `RegisterRequest` rules (`Password::min(8)->letters()->numbers()`, confirmed, unique) | `AuthTest`, `BlogFoundationTest` password hashing test | COMPLETED |
| 2.9 | User dashboard: welcome/name, total posts, published, draft, comments received, recent posts, quick actions (My Posts, Create New Post, account/logout) | `DashboardController@index`, `dashboard/index.blade.php`; stats scoped to `$request->user()` | `PostManagementTest`; `s2-dashboard.png` | COMPLETED |
| 2.10 | My Posts listing: title, category, status, created/updated dates, edit and delete actions | `Dashboard\PostController@index`, `dashboard/posts/index.blade.php`; own posts only, 8 per page | `PostManagementTest`; `s2-dashboard-posts.png` | COMPLETED |
| 2.11 | Create post: title, category, body, draft/published; server validation; unique slug; author from session; publication date; no trusted `user_id`; validation/success messages | `Dashboard\PostController@store`, `StorePostRequest`, `Post::uniqueSlug()` | `PostManagementTest`; `s2-post-create.png` | COMPLETED |
| 2.12 | Edit/update post: change title/category/body/status; owner only; preserve owner; regenerate slug safely on title change; correct publication dates; validation; feedback | `Dashboard\PostController@edit/update`, `UpdatePostRequest`, `PostPolicy`; explicit attribute writes; publication-date rules | `PostManagementTest`; `s2-post-edit.png`; `s2-forbidden-403.png` | COMPLETED |
| 2.13 | Delete post: owner only, POST/DELETE form with CSRF, vanilla-JS confirmation, success message, comments cascade | `Dashboard\PostController@destroy`, `PostPolicy::delete`, `public/js/app.js` confirm handler, DB cascade | `PostManagementTest`; `s2-dashboard-posts.png` | COMPLETED |
| 2.14 | Comments: authenticated users create comments on published posts; body required and length-validated; author from auth user; correct post; show author name/date; reject empty; validation/success messages; CSRF; guests blocked; **owner can delete own comment** | `CommentController@store/destroy`, `StoreCommentRequest`, `CommentPolicy::delete`; delete form only for owner with `@csrf`, `_method=DELETE`, `data-confirm`; non-owner gets error flash and comment retained | `tests/Feature/CommentTest.php` (8 creation + 4 deletion tests); `docs/session-2.md` section 2 | COMPLETED |
| 2.15 | Validation and security: CSRF, server-side validation, auth middleware, authorization, ownership, mass-assignment protection, safe route-model binding, output escaping, password handling, draft privacy, invalid/missing resource handling | Form requests, policies, `published()` scope, `abort_unless($post->isPublished(), 404)`, Blade escaping, `nl2br(e(...))`, bound queries | `AuthTest`, `PostManagementTest`, `CommentTest`, `PublicSiteTest`; `docs/session-2.md` section 6 | COMPLETED |
| 2.16 | Required controllers and named routes present | `HomeController`, `PostController`, `CategoryController`, `DashboardController`, `Dashboard\PostController`, `Auth\RegisteredUserController`, `Auth\AuthenticatedSessionController`, `CommentController`; all 19 web routes with the required names | `php artisan route:list --except-vendor` (37 routes: 19 web, 1 health, 17 `/api/v1`); `docs/session-2.md` section 3 | COMPLETED |
| 2.17 | UI details: flash messages for create/update/delete/comment; login/registration/validation errors; unauthorized access page; empty listings; old-input retention; field-specific errors; labels; keyboard accessibility; required indicators; delete confirmation; small interactions | Alert/error components, `@error` blocks, `old()` values, 403/404 views, AI flash messages, `data-confirm`, textarea counter, skip link | `AuthTest`, `PublicSiteTest`, `PostManagementTest`, `CommentTest`; `s2-register-validation.png`, `s2-forbidden-403.png`; screenshots | COMPLETED |
| 2.18 | Website feature tests for public pages, auth, post management, comments | PHPUnit feature test files | Final run: `PublicSiteTest` 16, `AuthTest` 12, `PostManagementTest` 18, `CommentTest` 12; full suite 156 passed (2008 assertions) | COMPLETED |
| 2.19 | Documentation of project, stack, setup, env, DB, migrations, seeding, running, routes, controllers, views, auth, security, coverage, actual test results, screenshots | `README.md`, `docs/session-2.md`, `screenshots/README.md` | Documentation files in repository; this matrix | COMPLETED |
| 2.20 | Session 2 Git: meaningful incremental commits, no secrets/dependencies tracked | Original local commits preserved; post-audit pagination commit `5187d02` added; `.env`/`vendor` ignored | `git log`; final Git checks | COMPLETED |
| 2.21 | `/api/health` still works; web changes leave API intact | Health closure retained in `routes/api.php` | `BlogFoundationTest`, `PublicApiTest`, route list | COMPLETED |

## 3. Session 3 — REST API and JWT authentication

### 3.1 JWT package, guard, and configuration

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 3.1.1 | Install exact package `php-open-source-saver/jwt-auth`; do not install `tymon/jwt-auth` | `composer.json` requires `php-open-source-saver/jwt-auth: ^2.10`; installed v2.10.0; `tymon/jwt-auth` absent | `composer.json`, `composer.lock`, `composer validate`; `docs/session-3.md` section 1 | COMPLETED |
| 3.1.2 | Publish JWT config; generate JWT secret; secret never committed/revealed; blank `JWT_SECRET=` in `.env.example`; `.env` ignored | `config/jwt.php`; project-local `.env` has generated secret; `.env.example` has `JWT_SECRET=`; `.env` ignored | `.env.example`; `git check-ignore .env`; repository secret scan; docs | COMPLETED |
| 3.1.3 | Keep `web` session guard intact; add separate `api` JWT guard using same users provider; protect API routes with `auth:api`; browser routes do not depend on JWT | `config/auth.php` guards/providers; API routes use `auth:api`; web routes use `web` session | `AuthApiTest` guard-separation tests; web `AuthTest`; `docs/session-3.md`; `docs/api.md` | COMPLETED |
| 3.1.4 | `User` implements `JWTSubject` with `getJWTIdentifier()` and `getJWTCustomClaims()`, preserving relationships/fillable/hidden/password hashing | `app/Models/User.php` | `AuthApiTest`, `BlogFoundationTest`, source inspection | COMPLETED |
| 3.1.5 | Versioned API prefix `/api/v1`; health endpoint unchanged | `routes/api.php`, `bootstrap/app.php` API routing | Route list (37 routes); `PublicApiTest` health test | COMPLETED |

### 3.2 Required endpoints

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 3.2.1 | `POST /api/v1/auth/register` — validate fields consistently with website; return JWT + safe user; 201; rate-limited | `Api\V1\AuthController@register`, reuses `Auth\RegisterRequest`, `throttle:api-register` 10/min, `UserResource` | `AuthApiTest`; `docs/api.md`; live API matrix | COMPLETED |
| 3.2.2 | `POST /api/v1/auth/login` — validate email/password, return JWT, generic error never revealing whether email exists, rate limiting, failed-login lockout | `Api\V1\AuthController@login`, `Api\V1\LoginRequest`, `throttle:api-login`, failed-attempt limiter (5/60s per email+IP), generic 401 `Invalid email or password.` | `AuthApiTest` (generic failure, lockout, throttle); `ErrorHandlingApiTest` | COMPLETED |
| 3.2.3 | `GET /api/v1/auth/me` — authenticated user, safe fields only | `AuthApiTest`; `AuthController@me`, `UserResource` | `AuthApiTest`; live API matrix | COMPLETED |
| 3.2.4 | `POST /api/v1/auth/refresh` — refresh JWT, invalidate old token per package behaviour | `AuthController@refresh`; old token blacklisted; grace period 0 | `AuthApiTest` refresh/invalidated-token test; live matrix | COMPLETED |
| 3.2.5 | `POST /api/v1/auth/logout` — invalidate current JWT | `AuthController@logout`; blacklists token; 401 on reuse | `AuthApiTest` logout test; live matrix; `s3-api-logout-200.png` (console evidence) | COMPLETED |
| 3.2.6 | Token responses include token, token type, expiry, safe user; never expose password hashes/remember tokens/private fields | `AuthController::tokenResponse()`, `UserResource` | `AuthApiTest`; `docs/session-3.md`; live matrix | COMPLETED |
| 3.2.7 | `GET /api/v1/categories` — list categories with published post counts | `Api\V1\CategoryController@index` | `PublicApiTest`; 71-check live matrix; `docs/api.md` | COMPLETED |
| 3.2.8 | `GET /api/v1/categories/{category:slug}` — category with paginated published posts; 404 unknown; published counts | `Api\V1\CategoryController@show`; slug binding; `CategoryResource`; paginated `PostSummaryResource` | `PublicApiTest` (pagination, validation, 404); live matrix | COMPLETED |
| 3.2.9 | `GET /api/v1/posts` — published only; pagination with sensible limits; search title/body; category filter; combined filters; drafts/future excluded | `Api\V1\PostController@index`, `ListPostsRequest`, `PaginationRequest`; default 10 max 50; escaped LIKE; `Post::published()` | `PublicApiTest` (listing, pagination limits, search, wildcard escaping, filters, ordering, validation); live matrix | COMPLETED |
| 3.2.10 | `GET /api/v1/posts/{post}` — **ID-based** detail for published posts; 404 drafts/future/missing/non-numeric; safe post details (title, slug, body, author, category, date, comments) | `Api\V1\PostController@show`; numeric route binding; `abort_unless($post->isPublished(), 404)`; `PostResource`, `AuthorResource`, `CommentResource`; related comments oldest first | `PublicApiTest` (ID detail, numeric-prefix rejection 404, draft/future 404, missing 404); live matrix; `s3-api-post-view-by-id-200.png` (console evidence) | COMPLETED |
| 3.2.11 | Retain useful slug-based compatibility alias if desired | `GET /api/v1/posts/slug/{post}` returns same `PostResource` | `PublicApiTest` slug-alias tests; route list | COMPLETED |
| 3.2.12 | `GET /api/v1/my/posts` — JWT protected; only authenticated user's posts; includes own drafts; paginated | `Api\V1\MyPostController@index`; starts from token user's posts; `PaginationRequest` | `PostApiTest`; live matrix; `s3-api-my-posts-200.png` (console evidence) | COMPLETED |
| 3.2.13 | `POST /api/v1/posts` — JWT; author from token; slug generated server-side; category/title/body/status/publication date validated; 201 | `Api\V1\MyPostController@store`, `Api\V1\StorePostRequest`, `Post::uniqueSlug()`; ignores client `user_id`/`slug` | `PostApiTest` (published/draft/scheduled/back-dated creation, validation, unique slugs); live matrix; `s3-api-post-create-201.png` (console evidence) | COMPLETED |
| 3.2.14 | `PUT/PATCH /api/v1/posts/{post}` — JWT + owner only; full update or partial update; title-change slug regeneration; publication-date handling; no ownership transfer; 403 non-owner; validation 422 | `Api\V1\MyPostController@update`, `Api\V1\UpdatePostRequest` (policy before validation), explicit attribute writes | `PostApiTest` (PUT, PATCH, slug collisions, publish/unpublish, ownership 403, 404, validation); live matrix; `s3-api-post-update-200.png`, `s3-api-post-update-403.png` (console evidence) | COMPLETED |
| 3.2.15 | `DELETE /api/v1/posts/{post}` — JWT + owner only; 204 empty body; comment cascade; 403 non-owner; 404 missing | `Api\V1\MyPostController@destroy`; policy check; 204 | `PostApiTest` (owner delete, cascade, ownership 403, 404, auth required); live matrix; `s3-api-post-delete-204.png` / `s3-api-post-delete-403.png` (console evidence) | COMPLETED |
| 3.2.16 | `POST /api/v1/posts/{id}/comments` — **ID-based**; JWT required; published posts only; author from token; body 2–1000 chars; whitespace rejected; safe JSON response; 201 | `Api\V1\CommentController@store`, `Api\V1\StoreCommentRequest`; route binding by numeric ID; draft/future 404 before validation; `CommentResource` | `CommentApiTest` (create by ID, author from token, validation boundaries, draft/future rejection, forged fields ignored, auth required, session cannot replace JWT); live matrix; `s3-api-comment-create-by-post-id-201.png` (console evidence) | COMPLETED |
| 3.2.17 | `DELETE /api/v1/comments/{id}` — JWT required; owner only; 204 empty body; 401; 403 non-owner; 404 missing | `Api\V1\CommentController@destroy`, `CommentPolicy::delete` via `Gate::forUser`; 204 | `CommentApiTest` (owner delete, counts match, non-owner 403 including post author, forged fields, missing 404, auth required, session rejected); live matrix; `s3-api-comment-delete-204.png` / `s3-api-comment-delete-403.png` (console evidence) | COMPLETED |

### 3.3 Architecture, resources, status codes, error handling

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 3.3.1 | Clean architecture: API controllers, form requests, resources, auth handling, consistent errors; not one monolithic controller | `Api\V1\{Auth,Category,Post,MyPost,Comment}Controller`; `Api\V1\*Request` classes; `Http\Resources\*`; `bootstrap/app.php` API exception rendering | `docs/session-3.md` sections 4–5; source files | COMPLETED |
| 3.3.2 | Laravel API Resources for User, Post, Category, Comment; never expose private fields; `data` wrapper; paginated `meta`/`links` | `UserResource`, `AuthorResource`, `CategoryResource`, `PostSummaryResource`, `PostResource`, `CommentResource` | `AuthApiTest`, `PublicApiTest`, `PostApiTest`, `CommentApiTest`; `docs/api.md` response examples | COMPLETED |
| 3.3.3 | Correct status codes: 200, 201, 204, 401, 403, 404, 422, 429, 500/405 as applicable | Controllers, `bootstrap/app.php`, exception rendering, rate limiters | API tests; `ErrorHandlingApiTest`; 71-check live matrix; `docs/api.md` status tables | COMPLETED |
| 3.3.4 | Consistent JSON errors; no stack traces, SQL errors, secrets, or internal exception details even with `APP_DEBUG=true` | `bootstrap/app.php` `api/*` exception rendering; generic 500 `Server Error.` | `ErrorHandlingApiTest` (403, 429, 500, 405); `docs/session-3.md` | COMPLETED |
| 3.3.5 | Pagination limits, search, category filtering documented and validated | `PaginationRequest`, `ListPostsRequest`; `docs/api.md` | `PublicApiTest`; `docs/api.md` | COMPLETED |

### 3.4 Security requirements (15 items)

| # | Security requirement | Implementation and evidence | Status |
| --- | --- | --- | --- |
| 3.4.1 | JWT authentication works | `auth:api` guard, register/login token flow; `AuthApiTest`, live matrix | COMPLETED |
| 3.4.2 | Invalid credentials cannot obtain a token | Generic 401 in `AuthController@login`; `AuthApiTest` invalid credentials tests | COMPLETED |
| 3.4.3 | Missing tokens cannot access protected routes | `auth:api` middleware; `AuthApiTest`, `PostApiTest`, `CommentApiTest` | COMPLETED |
| 3.4.4 | Invalid tokens rejected | JWT guard rejects malformed/invalid/expired tokens; `AuthApiTest`; live matrix | COMPLETED |
| 3.4.5 | Logged-out tokens invalidated | Blacklist on logout; `AuthApiTest` logout reuse 401 | COMPLETED |
| 3.4.6 | Refresh follows installed JWT package behaviour | Refresh issues new token and blacklists old; `AuthApiTest`; live matrix | COMPLETED |
| 3.4.7 | Users cannot modify another user's posts | `PostPolicy::update` + `MyPostController@update`; `PostApiTest` ownership 403; live matrix | COMPLETED |
| 3.4.8 | Users cannot delete another user's posts | `PostPolicy::delete` + `MyPostController@destroy`; `PostApiTest` ownership 403; live matrix | COMPLETED |
| 3.4.9 | Users cannot impersonate another author through `user_id` | Author from `$request->user('api')`; `user_id` not accepted in API requests; tests for forged fields | COMPLETED |
| 3.4.10 | Public API endpoints cannot expose drafts/future posts | `Post::published()`, `isPublished()` 404 checks; `PublicApiTest`, `PostApiTest`, `CommentApiTest`; live matrix | COMPLETED |
| 3.4.11 | Validation rejects invalid data | API form requests; `AuthApiTest`, `PublicApiTest`, `PostApiTest`, `CommentApiTest`; 422 cases in live matrix | COMPLETED |
| 3.4.12 | Login and registration are rate-limited appropriately | `throttle:api-login` 20/min, `throttle:api-register` 10/min, failed-login 5/60s; `AuthApiTest`, `ErrorHandlingApiTest` | COMPLETED |
| 3.4.13 | Sensitive user fields never returned | `UserResource` exposes safe fields only; `AuthApiTest`; `docs/api.md` | COMPLETED |
| 3.4.14 | JWT secret not committed | `.env` ignored, `.env.example` blank, secret scan; Git checks | COMPLETED |
| 3.4.15 | Existing browser session authentication remains functional | `web` guard unchanged; 76 web/foundation tests pass; live web checks | COMPLETED |

### 3.5 Automated API tests

| # | Lecturer requirement | Coverage | Evidence | Status |
| --- | --- | --- | --- | --- |
| 3.5.1 | JWT feature tests: register, invalid registration, login, invalid credentials, `/auth/me`, missing token, invalid token, refresh, logout/reuse rejection | `tests/Feature/Api/AuthApiTest.php` — 18 tests | Full suite 156 passed (2008 assertions); API tests 80 | COMPLETED |
| 3.5.2 | Public API feature tests: categories list/show, posts list/search/filter/paginate, published detail, 404 drafts/future | `tests/Feature/Api/PublicApiTest.php` — 20 tests | Same suite; `docs/session-3.md` section 8.1 | COMPLETED |
| 3.5.3 | Protected API feature tests: create post, invalid creation, author assignment, own posts only, update own, reject other's update, delete own, reject other's delete, comments with JWT, comments without JWT rejected, unpublished comments rejected, invalid body rejected, comment delete ownership | `tests/Feature/Api/PostApiTest.php` — 21 tests; `CommentApiTest.php` — 16 tests; `ErrorHandlingApiTest.php` — 5 tests | Same suite; `docs/session-3.md` section 8.1 | COMPLETED |
| 3.5.4 | Tests use configured testing database, not main database | `phpunit.xml` pins `tau_sen305_joel_blog_testing` with `force="true"`; `RefreshDatabase` | `phpunit.xml`; final DB checks show main untouched and testing reset to baseline | COMPLETED |

### 3.6 Postman collection, screenshot evidence, API documentation

| # | Lecturer requirement | Implementation | Evidence | Status |
| --- | --- | --- | --- | --- |
| 3.6.1 | Importable Postman collection with required requests | `docs/api_collection.json` (byte-identical to `postman/TAU-SEN305-Blog-API.postman_collection.json`), 18 requests in 7 folders, including register, login, current user, refresh, logout, categories, posts, search, filter, ID detail, my posts, create/update/delete post, create comment by ID, delete comment | Parsed valid JSON, Collection v2.1.0, 18 requests, SHA-256 `7F559E4B...DCCEA4`; `docs/api.md`; real Newman run 50 assertions 0 failed | COMPLETED |
| 3.6.2 | Reusable collection variables, bearer auth, example bodies/headers, no real secrets | `base_url`, `jwt_token` blank, slug/ID variables; collection-level bearer auth; no production credentials | Collection/environment inspection; secret audit in `docs/session-3.md` section 10.2 | COMPLETED |
| 3.6.3 | API documentation: base URL, auth flow, bearer usage, public/protected endpoints, parameters, request/response examples, validation errors, status codes, pagination/search/filter, ownership, refresh/logout, collection import | `docs/api.md` | Cross-checked against `route:list` (37 routes) and API tests; `docs/api.md` | COMPLETED |
| 3.6.4 | README documentation: project description, student details, technologies, setup/install, DB, running website, tests, API overview, JWT configuration, collection location, features | `README.md` | README sections; final student info `Joel Olubusoro Igbekele` / `24/10MSS050` | COMPLETED |
| 3.6.5 | **Genuine Postman/Thunder Client screenshots** showing real API requests/responses (login JWT, protected request, post create/update, comment create/delete, ownership denial), saved under `screenshots/api/` | Postman is **not installed**. Thunder Client 3.3.0 **is installed** in VS Code, but genuine Thunder Client captures were not completed because reliable GUI capture automation was not practical. Existing 16 PNGs are real-HTTP **console evidence captures** from this project, clearly labelled as not Postman/Thunder Client. | `screenshots/README.md`; `docs/session-3.md` section 10.1; 16 `s3-api-*.png` console captures; limitation documented | PARTIALLY COMPLETED |
| 3.6.6 | Do not fabricate screenshots or describe scripted evidence as actual Postman tests | All docs and `screenshots/README.md` explicitly state the captures are real-HTTP console evidence, not Postman/Thunder Client; no fake client UI images exist | `screenshots/README.md`; `docs/session-3.md`; `docs/api.md`; `README.md` | COMPLETED |

## 4. Final correction/verification checklist

| # | Final checklist requirement | Implementation / evidence | Status |
| --- | --- | --- | --- |
| 4.1 | Four required database tables exist | `users`, `categories`, `posts`, `comments` (plus framework tables); `docs/database-design.md`; DB inspection | COMPLETED |
| 4.2 | Foreign keys and Eloquent relationships work | Foreign keys + relationship tests in `BlogFoundationTest` | COMPLETED |
| 4.3 | Seeders work | `migrate:fresh --seed --force` on testing DB gave 6 users / 8 categories / 18 posts (14 published, 4 drafts) / 36 comments | COMPLETED |
| 4.4 | Public homepage displays published posts with pagination | Post-audit fix: `paginate(6)->withQueryString()` + `<x-pagination>`; two new `PublicSiteTest` tests; live page 1 and page 2 verified; refreshed screenshots | COMPLETED |
| 4.5 | Single-post pages work | `PostController@show`; `PublicSiteTest`; `s2-post-detail-*.png` | COMPLETED |
| 4.6 | Category filtering works | `PostController@index` filter + `CategoryController`; `PublicSiteTest`; screenshots | COMPLETED |
| 4.7 | Search works | `PostController@index` escaped LIKE search; `PublicSiteTest`; `s2-search-filter.png` | COMPLETED |
| 4.8 | Authenticated users can create, edit, delete own posts | `Dashboard\PostController` + `PostPolicy`; `PostManagementTest` (18) | COMPLETED |
| 4.9 | Users can create and delete their own comments | Web: `CommentController@store/destroy` + `CommentPolicy`; API: `Api\V1\CommentController@store/destroy`; `CommentTest`, `CommentApiTest` | COMPLETED |
| 4.10 | Users cannot delete another user's comments | Web: `CommentTest` non-owner denial; API: `CommentApiTest` non-owner 403; live matrix | COMPLETED |
| 4.11 | Required REST endpoints exist | All required endpoints present; `route:list --except-vendor` shows 37 routes (19 web + health + 17 API v1) | COMPLETED |
| 4.12 | Required ID-based post and comment routes work | `GET /api/v1/posts/{post}`, `POST /api/v1/posts/{post}/comments`, `DELETE /api/v1/comments/{comment}`; tests + live matrix | COMPLETED |
| 4.13 | JWT registration and login work | `AuthApiTest`, live matrix, console evidence | COMPLETED |
| 4.14 | JWT-protected endpoints reject unauthenticated requests | 401 tests across `AuthApiTest`, `PostApiTest`, `CommentApiTest`; live matrix | COMPLETED |
| 4.15 | Token refresh and logout work | `AuthApiTest`; console evidence; live matrix | COMPLETED |
| 4.16 | Ownership restrictions work | Policy checks in web and API; tests for non-owner 403/unchanged data; live matrix | COMPLETED |
| 4.17 | Laravel API Resources used | `UserResource`, `AuthorResource`, `CategoryResource`, `PostSummaryResource`, `PostResource`, `CommentResource` | COMPLETED |
| 4.18 | Correct HTTP status codes returned | 200/201/204/401/403/404/405/422/429/500 covered by API tests, live matrix, console evidence | COMPLETED |
| 4.19 | API collection exists at `docs/api_collection.json` | Present, valid, identical to `postman/` copy, 18 requests, SHA-256 recorded | COMPLETED |
| 4.20 | README contains correct student information | README consistently uses Joel Olubusoro Igbekele / `24/10MSS050`; attributed template reference only | COMPLETED |
| 4.21 | API documentation matches actual routes | `docs/api.md` checked against `route:list` and API tests | COMPLETED |
| 4.22 | Existing website screenshots preserved | 18 web screenshots in `screenshots/`; homepage desktop/mobile refreshed after pagination fix, other 16 retained from this project's earlier capture | COMPLETED |
| 4.23 | `.env` and secrets not tracked; `.env.example` current | `.env` ignored and untracked; `.env.example` has blank `APP_KEY=`, `JWT_SECRET=`, `DB_PASSWORD=`; no tracked vendor/node_modules/cache; secret scan in docs | COMPLETED |
| 4.24 | Tests pass (final run) | `php artisan test`: **156 passed (2008 assertions)**, 0 failed, 33.45s | COMPLETED |
| 4.25 | Pint passes | `php vendor/bin/pint --test`: `{"tool":"pint","result":"passed"}` | COMPLETED |
| 4.26 | Composer validation passes | `composer validate --no-check-publish`: `./composer.json is valid` | COMPLETED |
| 4.27 | Git working tree clean after commits; changes local; nothing pushed | Final commit/status recorded in final report; no remote; `git remote -v` empty | COMPLETED (final state verified after commits) |
| 4.28 | Genuine API-client screenshots captured if client available | Thunder Client 3.3.0 installed, but genuine 16-case capture not completed; console evidence retained and labelled | PARTIALLY COMPLETED |
| 4.29 | Composer security audit reported honestly | `composer audit --no-interaction`: `No security vulnerability advisories found.` (exit 0) | COMPLETED |

## 5. Bonus / optional items

| # | Bonus item | Implementation / evidence | Status |
| --- | --- | --- | --- |
| 5.1 | Comprehensive JWT/protected-route feature tests (bonus) | 80 API feature tests across `AuthApiTest` (18), `PublicApiTest` (20), `PostApiTest` (21), `CommentApiTest` (16), `ErrorHandlingApiTest` (5); includes JWT flows, protected routes, ownership, token refresh/logout/blacklist, validation and error handling; all passing in final 156-test run | COMPLETED (verified bonus) |
| 5.2 | Image uploads (optional extension sometimes associated with blog bonuses) | Not implemented; not claimed anywhere. Posts use text body only. | NOT COMPLETED |
| 5.3 | Comment editing, comment pagination, rich text, password reset, email verification, profile management, admin panel, category management, API doc generators, deployment config | Not implemented; explicitly listed as out of scope in `docs/session-3.md` section 11; not claimed | NOT COMPLETED (by design) |

## 6. Known limitations and gaps

1. **Genuine Thunder Client/Postman screenshots (PARTIALLY COMPLETED):** Postman is not installed; Thunder Client 3.3.0 is installed in VS Code but a full 16-case genuine capture session was not completed. The 16 `screenshots/api/s3-api-*.png` files are real-HTTP console evidence captured from this project's running API, clearly labelled as not Postman/Thunder Client. The collection is importable and was verified by a real Newman 6.2.3 run (50 assertions, 0 failed).
2. **General API rate limit live 429 (COMPLETED by tests, not separately driven live):** covered by `PublicApiTest`/`ErrorHandlingApiTest`; the 71-check live matrix and 36-assertion console sequence did not send 61 requests in one window.
3. **Randomized-order PHPUnit runs:** not performed; recorded runs are default order.
4. **Newman and 71-check live matrix timing:** these were executed earlier in the build, before the homepage pagination change. The pagination change touched only web controller/view/tests, not API code; the final fresh automated run (156 tests) and route list cover the final code.
5. **GitHub publication:** intentionally not performed; assignment work is local-only, no remote configured, nothing pushed.

## 7. Final verification snapshot (1 January 2027)

| Check | Actual result |
| --- | --- |
| `php artisan test --colors=never` | **156 passed (2008 assertions)**, 0 failed; PHPUnit duration 33.45s |
| `php vendor/bin/pint --test` | passed (`{"tool":"pint","result":"passed"}`) |
| `composer validate --no-check-publish` | `./composer.json is valid` |
| `composer audit --no-interaction` | `No security vulnerability advisories found.` (exit 0) |
| `php artisan route:list --except-vendor` | 37 routes: 19 web, `GET /api/health`, 17 `/api/v1` |
| Homepage pagination live check | `GET /` and `GET /?page=2` returned 200; six post cards each; page 2 shows different posts; pagination links present |
| Collection JSON | valid Collection v2.1.0, 18 requests in 7 folders, both copies byte-identical, SHA-256 `7F559E4B01C73A6722908AEC17654606791DAB6C8DF79EC3B6A49D4B25DCCEA4` |
| Environment safety | `.env` ignored and untracked; `.env.example` has blank `APP_KEY=`, `JWT_SECRET=`, `DB_PASSWORD=`; no tracked `vendor/`, `node_modules/`, cache files |
| Main database `tau_sen305_joel_blog` | 6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments; untouched by tests |
| Testing database `tau_sen305_joel_blog_testing` | restored to baseline after captures: 6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments |
| Git | local branch `main`, no remote; final commit count/status reported in final report |

## 8. Where the evidence lives

| Evidence | Location |
| --- | --- |
| Setup, features, verification summary, attribution | `README.md` |
| Session 1 foundation, schema, migrations, models, seeders, tests | `docs/session-1.md`, `docs/database-design.md` |
| Session 2 web features, routes, security, tests, screenshots index | `docs/session-2.md` |
| Session 3 API implementation, isolation incident, live verification, evidence method and limitations | `docs/session-3.md` |
| API reference and collection instructions | `docs/api.md` |
| Screenshot index, capture method, genuine-client limitation | `screenshots/README.md` |
| Web screenshots (18) and API evidence captures (16) | `screenshots/`, `screenshots/api/` |
| Importable API collection and environment | `docs/api_collection.json`, `postman/` |
| Requirement-to-implementation/evidence/status matrix | `docs/requirements-traceability.md` (this file) |
