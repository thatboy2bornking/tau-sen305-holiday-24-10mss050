# Session 2 — Web Application: Implementation and Verification Record

- **Course:** TAU-SEN 305 — Advanced Web Application Development
- **Student:** Joel Olubusoro Igbekele
- **Matric number:** `24/10MSS050`
- **Project folder:** `tau-sen305-joel-blog`
- **Application database:** `tau_sen305_joel_blog`
- **Testing database:** `tau_sen305_joel_blog_testing`
- **Record date:** 1 January 2027

This record documents the web application layer (Blade + Bootstrap 5 + vanilla JavaScript, session authentication, author dashboard, post management with ownership, and comments) as it exists in this project. The feature code was **inherited from the reference template** `tau-sen305-holiday-24-10mss054` (see `README.md` and `docs/session-1.md` for the template attribution and reuse method); the project-local work was personalisation, environment setup, verification and screenshot evidence, plus the post-audit homepage pagination correction recorded in section 11.

## 1. Environment

| Component | Verified value |
| --- | --- |
| PHP | 8.4.29 |
| Laravel | 12.78.0 |
| MySQL | 8.4.9 (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) |
| Composer | 2.11.4 |
| PHPUnit | 11.5.58 |
| Laravel Pint | 1.33.0 |
| Bootstrap | 5.3.3 served locally from `public/assets/bootstrap/` (no CDN) |
| Custom CSS / JavaScript | `public/css/app.css`, `public/js/app.js` — no build step |
| Headless browser for screenshots | Google Chrome 159 (Chrome DevTools Protocol), driven by a temporary Node.js v26.15.0 script kept outside the repository |
| Screenshot viewports | Desktop 1440×1000; mobile 390×844; full-page captures |

The application uses **Blade templates, Bootstrap 5.3.3, and vanilla JavaScript only**. No React, Vue, Next.js, or other frontend framework and no npm/Vite build step is required.

Personalisation applied for this project: the shared footer `resources/views/partials/footer.blade.php` shows `Joel Olubusoro Igbekele · Matric No. 24/10MSS050`. The application name `TAU-SEN 305 Blog` comes from `.env`/`.env.example`. After the compliance audit, `app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php`, and `tests/Feature/PublicSiteTest.php` were changed to paginate the public homepage directly at `/` (six published posts per page); no other application view, controller, request, policy, CSS, or JavaScript file was changed for this project.

## 2. Features present

### Public website

- **Home page (`/`)** — editorial hero, live platform statistics (published posts, categories, authors with published posts), a featured post from the current page, **paginated published posts directly at `/` (six per page, page-two shows different posts, pagination links, empty state when none exist)**, the top six categories ordered by published post count then name, and calls to action. Drafts and future-dated posts are excluded.
- **Posts listing (`/posts`)** — published posts only, six per page; search across title and body; filter by category slug; both filters combine and survive pagination; empty state when nothing matches.
- **Single post (`/posts/{post:slug}`)** — full body with paragraphs, author name, category, publication date, reading-time estimate, comment count and comment list (oldest first), related posts from the same category (up to three), and a comment form for signed-in users or a sign-in prompt for guests. Drafts, future-dated posts, and unknown slugs return **404**.
- **Categories directory (`/categories`)** — every category with its number of published posts.
- **Category page (`/categories/{category:slug}`)** — published posts in that category, six per page, pagination, empty state, and **404** for an unknown slug.
- **Custom error pages** — branded 403 and 404 pages.
- `/api/health` returns the Session 1 JSON health response.

### Session-based authentication

- Registration with name, email, password, and password confirmation; new users are signed in and redirected to the dashboard.
- Login with optional "remember me"; logout invalidates the session and regenerates the CSRF token.
- Validation messages, old-input retention after failed submissions (passwords never flashed back), and status flash messages.
- Login throttling after five failed attempts per email + IP within 60 seconds.
- Guests are redirected to the login page for protected pages; signed-in users are redirected away from login and registration.

### Author dashboard

- **Dashboard (`/dashboard`)** — live statistics calculated only from the signed-in user's own content: total posts, published posts, draft posts, and comments received across their posts; the five most recently updated own posts; quick links to create and manage posts.
- **My Posts (`/dashboard/posts`)** — only the signed-in user's own posts, eight per page, with status badges, category, updated date, edit link, and a delete button with confirmation prompt.
- **Create post (`/dashboard/posts/create`)** — title, category, body, and status (draft or published). The slug is generated on the server, the author is taken from the session, and publishing sets `published_at`.
- **Edit / update (`/dashboard/posts/{post}/edit`)** — owner only. Keeping the title keeps the existing slug; changing the title regenerates a unique slug. Published → published keeps the original publication date; draft → published records the current time; moving to draft clears `published_at`. Ownership cannot be changed through the form.
- **Delete (`DELETE /dashboard/posts/{post}`)** — owner only, with a JavaScript confirmation prompt; the database cascade removes the post's comments.
- Flash messages after create, update, and delete.

### Comments

- Signed-in users can comment on **published** posts only; drafts and future-dated posts return 404 before validation.
- The comment body is required, plain text, 2–1000 characters; whitespace-only comments are rejected.
- The author is always the signed-in user and the post comes from route-model binding, so neither can be spoofed; forged `user_id` form fields are ignored.
- After posting, the user is redirected to the post's `#comments` section with a flash message.
- **Owner-only comment deletion:** a delete form is rendered only for the signed-in comment owner, with `@csrf`, `@method('DELETE')`, `data-confirm`, and the confirmation prompt from `public/js/app.js`. Deleting calls `DELETE /comments/{comment}`; the controller checks `CommentPolicy::delete` (`$user->id === $comment->user_id`). A non-owner gets the error flash `You can only delete your own comments.` and the comment is retained; a missing/invalid CSRF token returns **419** and deletes nothing; guests are redirected to login.
- Comment editing is not implemented.

### Frontend, design, and UX

- "Ink & paper" editorial theme in `public/css/app.css` (brand green `#1e5b43`, warm accent `#b96f27`, paper background `#f6f4ee`).
- Two layouts (public and dashboard), shared navbar/footer/dashboard-nav partials, and reusable Blade components for alerts, avatars, post cards, pagination, form errors, and empty states.
- Bootstrap 5.3.3 served locally, so the site works without a CDN or frontend build.
- `public/js/app.js` adds two progressive enhancements: confirmation prompts for `form[data-confirm]` and a live character counter for `textarea[data-maxlength]`. Validation and authorization always happen on the server.

## 3. Routes (final project state)

`php artisan route:list --except-vendor` on this project reports **37 routes**: **19 web routes**, `GET /api/health`, and 17 `/api/v1` routes. The 19 web routes are:

| Method | URI | Name | Handler | Access |
| --- | --- | --- | --- | --- |
| GET | `/` | `home` | `HomeController@index` | Public (published posts, 6 per page with pagination) |
| GET | `/posts` | `posts.index` | `PostController@index` | Public (search + category filter, 6 per page) |
| GET | `/posts/{post:slug}` | `posts.show` | `PostController@show` | Public, published only (404 otherwise) |
| GET | `/categories` | `categories.index` | `CategoryController@index` | Public |
| GET | `/categories/{category:slug}` | `categories.show` | `CategoryController@show` | Public (published posts, 6 per page) |
| GET | `/register` | `register` | `Auth\RegisteredUserController@create` | Guest |
| POST | `/register` | `register.store` | `Auth\RegisteredUserController@store` | Guest |
| GET | `/login` | `login` | `Auth\AuthenticatedSessionController@create` | Guest |
| POST | `/login` | `login.store` | `Auth\AuthenticatedSessionController@store` | Guest |
| POST | `/logout` | `logout` | `Auth\AuthenticatedSessionController@destroy` | Auth |
| GET | `/dashboard` | `dashboard` | `DashboardController@index` | Auth |
| GET | `/dashboard/posts` | `dashboard.posts.index` | `Dashboard\PostController@index` | Auth (own posts, 8 per page) |
| GET | `/dashboard/posts/create` | `dashboard.posts.create` | `Dashboard\PostController@create` | Auth |
| POST | `/dashboard/posts` | `dashboard.posts.store` | `Dashboard\PostController@store` | Auth |
| GET | `/dashboard/posts/{post}/edit` | `dashboard.posts.edit` | `Dashboard\PostController@edit` | Auth + owner |
| PUT, PATCH | `/dashboard/posts/{post}` | `dashboard.posts.update` | `Dashboard\PostController@update` | Auth + owner |
| DELETE | `/dashboard/posts/{post}` | `dashboard.posts.destroy` | `Dashboard\PostController@destroy` | Auth + owner |
| POST | `/posts/{post:slug}/comments` | `comments.store` | `CommentController@store` | Auth, published posts only |
| DELETE | `/comments/{comment}` | `comments.destroy` | `CommentController@destroy` | Auth + comment author |

Notes:

- Public post routes bind by **slug** (`{post:slug}`); dashboard routes bind by numeric id.
- `PUT` and `PATCH` are both accepted for post updates.
- The comment delete form is submitted as `POST` with `_method=DELETE` and `@csrf`, so the browser form works without JavaScript and still passes Laravel's method spoofing and CSRF checks.
- The API routes are documented in `docs/session-3.md` and `docs/api.md`.

## 4. Controllers, requests, model, and policies

| Controller | Responsibility | Key implementation details |
| --- | --- | --- |
| `Auth\RegisteredUserController` | Registration form; create account and sign in. | Creates the user from validated `name`, `email`, `password`; `Auth::login($user)`; `$request->session()->regenerate()`; redirects to `intended(route('dashboard'))` with a welcome flash. |
| `Auth\AuthenticatedSessionController` | Login form; authenticate; log out. | Calls `LoginRequest::authenticate()`, regenerates the session, redirects to `intended(route('dashboard'))`. Logout uses `Auth::guard('web')->logout()`, `session()->invalidate()`, `session()->regenerateToken()`, redirects to `home`. |
| `HomeController` | Public homepage. | Published posts paginated six per page (`paginate(6)->withQueryString()`), with author and category (current page's first post is featured); top six categories by published post count then name; live stats. Pagination links render via the shared `pagination` component; drafts/future posts are excluded by the `published()` scope. |
| `PostController` | Public post listing and single post. | Published posts only, six per page with `withQueryString()`; search escapes `\`, `%`, `_` LIKE wildcards; category filter via `whereHas('category', slug)`. `show` aborts 404 unless `isPublished()`, eager-loads author, category, comments (with authors, oldest first), and up to three related published posts from the same category. |
| `CategoryController` | Category directory and category post listing. | `index`: all categories with `published_posts_count`, ordered by name. `show`: published posts in the bound category, six per page. |
| `DashboardController` | Signed-in author dashboard. | Statistics computed only from `$request->user()`'s posts: total, published, draft, comments received. Five most recently updated own posts with category. |
| `Dashboard\PostController` | Author post listing and CRUD. | `index`: `$request->user()->posts()` with category, latest updated, eight per page. `store`: owner from session, `Post::uniqueSlug()`, `published_at = now()` when published else `null`. `edit`/`update`/`destroy`: `Gate::authorize('update' \| 'delete', $post)`. Update regenerates the slug only when the title changes, preserves `published_at` when staying published, and fills only explicit attributes so `user_id` cannot change. |
| `CommentController` | Store a comment on a published post; delete own comment. | `store`: `abort_unless($post->isPublished(), 404)`; creates through `$post->comments()->create()` with `user_id` from the authenticated user; redirects to `posts.show` with fragment `comments` and a flash message. `destroy`: checks `$user->cannot('delete', $comment)` via `CommentPolicy`; denial redirects back to the post's `#comments` (or `/posts` if the post is not public) with the error flash and deletes nothing; success deletes the comment and redirects with `Your comment has been deleted.`. |

### Form requests and validation

| Form request | Used by | Rules |
| --- | --- | --- |
| `Auth\RegisterRequest` | `RegisteredUserController@store` | Trims `name`, lowercases/trims `email`. `name`: required, string, max 255. `email`: required, string, lowercase, email, max 255, unique in `users`. `password`: required, confirmed, `Password::min(8)->letters()->numbers()`. Custom messages. |
| `Auth\LoginRequest` | `AuthenticatedSessionController@store` | Lowercases/trims `email`. `email`: required, string, email. `password`: required, string. `authenticate()` enforces a `RateLimiter` of **5 failed attempts** per email + IP with a 60-second decay window, supports "remember me", clears the limiter on success, and reports failures on the `email` field. |
| `StorePostRequest` | `Dashboard\PostController@store` | `title`: required, string, max 255. `category_id`: required, integer, exists in `categories.id`. `body`: required, string, min 10, max 50,000. `status`: required, string, `Rule::enum(PostStatus::class)`. `user_id` and `slug` are never accepted. |
| `UpdatePostRequest` | `Dashboard\PostController@update` | Same rules as `StorePostRequest`. Ownership is never accepted from the request. |
| `StoreCommentRequest` | `CommentController@store` | `body`: required, string, min 2, max 1000. Custom messages. |

### Model and authorization additions

- `App\Models\Post` — the Session 1 `$fillable`, casts, scopes, relationships, and slug hook remain. Added `isPublished(): bool` (published, non-null `published_at`, and `published_at <= now()`), `uniqueSlug(string $title, ?int $ignorePostId = null): string` (appends `-2`, `-3`, … until unique), and `readingMinutes(): int` (about 200 words per minute, minimum 1).
- `App\Policies\PostPolicy` — `view`, `update`, and `delete` all return `$user->id === $post->user_id`.
- `App\Policies\CommentPolicy` — `delete` returns `$user->id === $comment->user_id`; registered in `AppServiceProvider::boot()` alongside `PostPolicy`.
- `AppServiceProvider::boot()` configures `Authenticate::redirectUsing()` (guests → `login` for non-JSON requests) and `RedirectIfAuthenticated::redirectUsing()` (signed-in → `dashboard`).

## 5. Views and assets

| Area | Files |
| --- | --- |
| Layouts | `layouts/app.blade.php` (public shell), `layouts/dashboard.blade.php` (authenticated shell with dashboard navigation) |
| Partials | `partials/navbar.blade.php`, `partials/footer.blade.php`, `partials/dashboard-nav.blade.php` |
| Components | `components/alert.blade.php`, `components/avatar.blade.php`, `components/post-card.blade.php`, `components/pagination.blade.php`, `components/form-error.blade.php`, `components/empty-state.blade.php` |
| Public pages | `home.blade.php`, `posts/index.blade.php`, `posts/show.blade.php`, `categories/index.blade.php`, `categories/show.blade.php` |
| Authentication | `auth/login.blade.php`, `auth/register.blade.php` |
| Dashboard | `dashboard/index.blade.php`, `dashboard/posts/index.blade.php`, `dashboard/posts/create.blade.php`, `dashboard/posts/edit.blade.php`, `dashboard/posts/_form.blade.php` |
| Errors | `errors/403.blade.php`, `errors/404.blade.php` |

Frontend assets:

| File | Purpose |
| --- | --- |
| `public/assets/bootstrap/bootstrap.min.css` | Bootstrap 5.3.3 stylesheet, served locally |
| `public/assets/bootstrap/bootstrap.bundle.min.js` | Bootstrap 5.3.3 bundle |
| `public/css/app.css` | Editorial theme, layout, components, responsive rules, `.comment-delete-form` spacing |
| `public/js/app.js` | Confirmation prompt (`form[data-confirm]`) and textarea character counter (`textarea[data-maxlength]`) |

## 6. Authentication, security, and ownership

| Action | Who | Enforcement | Failure behaviour |
| --- | --- | --- | --- |
| Browse homepage, listings, categories, published posts | Everyone | `published()` scope; single posts use `abort_unless($post->isPublished(), 404)` | Drafts, future posts, missing slugs → 404 |
| Register, log in | Guests only | `guest` middleware | Signed-in users redirected to `dashboard` |
| View dashboard, own post list | Signed-in | `auth`; queries start from `$request->user()->posts()` | Guests redirected to `login` |
| Create post | Signed-in | `auth`; `StorePostRequest`; owner assigned via `$request->user()->posts()->create()` | Guests redirected to `login`; invalid input redirects back with errors |
| Edit or update a post | Owner only | `auth`; `Gate::authorize('update', $post)` via `PostPolicy::update` | Another user receives **403**; post unchanged |
| Delete a post | Owner only | `auth`; `Gate::authorize('delete', $post)` via `PostPolicy::delete` | Another user receives **403**; post remains |
| Submit a comment | Signed-in; published posts only | `auth`; `abort_unless($post->isPublished(), 404)`; `StoreCommentRequest`; author from session | Guests redirected to `login`; draft/future post 404; invalid body redirects back with errors |
| Delete a comment | Comment author only | `auth`; CSRF; `CommentPolicy::delete` via `$user->cannot('delete', $comment)` | Non-owner redirected back with error flash and comment retained; missing CSRF → **419**, nothing deleted |

Additional protections in place:

- **Ownership cannot be forged.** Post forms accept only `title`, `category_id`, `body`, and `status`; `user_id` is set from the session on create and never included in the update attribute list. `PostPolicy` requires `$user->id === $post->user_id`.
- **Comment authorship and target are fixed server-side.** The post comes from route-model binding and `user_id` from `$request->user()`; request fields cannot override them.
- **Draft privacy.** Every public listing uses `Post::published()`; single-post and comment routes re-check `isPublished()` and return 404, even for the draft's own author.
- **Server-side validation.** All input is validated by form requests; status must be the `PostStatus` enum, category must exist, post body 10–50,000 characters, comment bodies 2–1000 characters with whitespace-only rejected.
- **Output escaping.** Blade `{{ … }}` escapes dynamic text; post paragraphs and comment bodies render through `nl2br(e($value))`, so stored HTML is displayed as text.
- **Slug integrity.** Slugs are generated server-side with `Post::uniqueSlug()`; the unique index on `posts.slug` is the final backstop.
- **Search safety.** `\`, `%`, `_` in the search term are escaped before the `LIKE` clause; queries use bound parameters through Eloquent.
- **CSRF.** Every state-changing form (including logout and comment deletion) carries `@csrf`; a missing or invalid token gets **419**.
- **Rate limiting.** Failed logins are throttled per email + IP (5 attempts, 60-second decay).
- **No secrets in the frontend.** No API keys, JWT secrets, database credentials, or `.env` values are rendered into pages.

## 7. Database changes

**No new migrations and no schema changes were introduced by Session 2.** The inherited Session 1 schema supports all web features.

- `tau_sen305_joel_blog` was left at its seeded baseline: **6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments**.
- The live verification and screenshot runs were executed against the testing database `tau_sen305_joel_blog_testing`, after which it was reset and re-seeded (`migrate:fresh --seed --force`) to the same baseline.

## 8. Automated tests — results on this project

Command: `php artisan test --colors=never`

Actual result on this project (1 January 2027):

```text
Tests:    156 passed (2008 assertions)
Duration: 33.45s
```

This is the final post-correction run on this project (1 January 2027, 0 failed; wall time 35.61s). Earlier runs before the homepage pagination addition recorded 154 tests, 1990 assertions. The 156 tests comprise 80 API tests and 76 Session 1-2/example/unit tests. The web-related test files are:

| Test file | Tests | Focus |
| --- | --- | --- |
| `tests/Feature/PublicSiteTest.php` | 16 | Homepage load/privacy, **homepage pagination (6 per page, page 2 differs, drafts/future excluded, empty state)**, post listing/search/filter/pagination, post detail, draft/future 404, categories index/show/empty/404, API health coexistence |
| `tests/Feature/AuthTest.php` | 12 | Registration, login, throttling, logout, guest/auth redirects, validation, old input |
| `tests/Feature/PostManagementTest.php` | 18 | Dashboard statistics, my-posts listing, create/update/delete, slugs, publication dates, validation, ownership, draft privacy |
| `tests/Feature/CommentTest.php` | 12 | Comment creation and display rules (8) plus owner-only comment deletion on the website (4): owner deletes own comment and the post page refreshes without it; non-owner denied with error flash and comment retained; guest redirected and nothing deleted; delete form rendered only for the owner with `@csrf`, `_method=DELETE`, `data-confirm` |
| `tests/Feature/BlogFoundationTest.php` | 16 | Session 1 schema, seeders, factories, relationships, scopes, constraints, cascades, API health |
| `tests/Feature/ExampleTest.php` | 1 | `GET /` returns 200 |
| `tests/Unit/ExampleTest.php` | 1 | Framework sanity test |
| API test files (`tests/Feature/Api/*`) | 80 | See `docs/session-3.md` |
| **Total** | **156** | **2008 assertions** |

The tests use `RefreshDatabase` against `tau_sen305_joel_blog_testing` (configured in `phpunit.xml` with `force="true"` and `CACHE_STORE=array`) and never touch `tau_sen305_joel_blog`.

Code style and manifest checks on this project:

```text
php vendor/bin/pint --test               -> passed
composer validate --no-check-publish     -> ./composer.json is valid
composer audit --no-interaction          -> No security vulnerability advisories found. (exit 0)
```

## 9. Live web-flow verification on this project

A temporary Node.js verification script outside the repository sent real HTTP requests with a cookie jar and real CSRF tokens to the running application and inspected responses together with the database state. The PHP server was started with a temporary `auto_prepend_file` helper (also outside the repository) that pins the runtime database connection to `tau_sen305_joel_blog_testing`, so every request landed in the testing database. A probe registration confirmed the probe row existed in the testing database and not in the main database (main stayed at 6 users).

Actual result: **33 passed, 0 failed (total 33)**.

```text
PASS  GET /register returns 200 with form
PASS  POST /register redirects to dashboard
PASS  authenticated dashboard shows new user name
PASS  GET create post form returns 200
PASS  POST create draft redirects to My Posts
PASS  new draft appears on My Posts with an edit link
PASS  draft post is hidden from the public site (404)
PASS  GET edit form returns 200 with existing values
PASS  POST update to publish redirects to My Posts
PASS  published post is visible publicly with its new title
PASS  signed-in post page shows comment form and character counter
PASS  POST comment redirects back to comments section
PASS  posted comment is visible with flash and delete form
PASS  own comment exposes an owner-only delete form target
PASS  POST without CSRF token returns 419
PASS  seeded demo user can log in
PASS  non-owner cannot open another user's edit form (403)
PASS  non-owner cannot update another user's post (403)
PASS  post is unchanged after non-owner update attempt
PASS  non-owner comment delete redirects back with denial
PASS  non-owner sees error flash and comment is retained
PASS  non-owner cannot delete another user's post (403)
PASS  post is still public after non-owner delete attempt
PASS  owner deletes comment with CSRF and redirects to comments
PASS  comment is removed with success flash
PASS  owner deletes post redirects to My Posts
PASS  deleted post returns 404 publicly
PASS  logout redirects to home
PASS  guest is redirected away from dashboard after logout
PASS  login with new account redirects to dashboard
PASS  logged-in dashboard loads again
PASS  search + category filter returns matching published post
PASS  posts listing paginates (page 2 differs and links to page 3)
```

After the run the testing database was reset and re-seeded to the baseline (6 users, 8 categories, 18 posts, 36 comments); the main database stayed unchanged at the same baseline.

The 33-check live web-flow script was recorded before the homepage pagination correction. The correction was then checked live against the single pinned testing server: `GET /` and `GET /?page=2` both returned 200, showed six post cards each (the next six seeded published posts on page 2), and rendered pagination links; the final 156-test suite covers drafts/future exclusion and the empty state. No server remained running after the check.

## 10. Screenshots on this project

**18 fresh web screenshots** were captured from this project's running application using headless Google Chrome 159 over the DevTools Protocol, against the testing database. Desktop captures used a 1440×1000 viewport and the mobile capture 390×844; every capture was full-page and every page reported **0px horizontal overflow**. The desktop and mobile homepage screenshots were recaptured after the pagination correction (same method and testing database; still 0px overflow). The capture script lives outside the repository and is not committed. Full details, URLs, and the capture method are in [`screenshots/README.md`](../screenshots/README.md).

| File | State shown | Image size |
| --- | --- | --- |
| `screenshots/s2-home-page.png` | Public homepage (guest, desktop), six cards and pagination control | 1440×2530 |
| `screenshots/s2-home-mobile.png` | Public homepage (guest, mobile), six cards and previous/next pagination | 390×5071 |
| `screenshots/s2-posts-index.png` | `/posts` listing, first page | 1440×1582 |
| `screenshots/s2-posts-page-2.png` | `/posts?page=2` pagination state | 1440×1582 |
| `screenshots/s2-posts-search-filter.png` | `/posts?search=study&category=education` combined filters | 1440×1164 |
| `screenshots/s2-post-detail.png` | Published post page as a guest | 1440×2214 |
| `screenshots/s2-categories.png` | `/categories` directory with published counts | 1440×1000 |
| `screenshots/s2-category-posts.png` | `/categories/technology` category page | 1440×1002 |
| `screenshots/s2-login.png` | Login form | 1440×1073 |
| `screenshots/s2-register.png` | Registration form | 1440×1247 |
| `screenshots/s2-register-validation.png` | Registration form after a real invalid submission, showing server-side validation errors and retained old email | 1440×1548 |
| `screenshots/s2-draft-404.png` | Custom 404 page for a draft post slug | 1440×1000 |
| `screenshots/s2-forbidden-403.png` | Custom 403 page for a non-owner opening another user's edit form | 1440×1000 |
| `screenshots/s2-dashboard.png` | Signed-in author dashboard with live statistics | 1440×1161 |
| `screenshots/s2-dashboard-posts.png` | My Posts listing with status badges and actions | 1440×1112 |
| `screenshots/s2-post-create.png` | Create-post form | 1440×1523 |
| `screenshots/s2-post-edit.png` | Edit-post form | 1440×1695 |
| `screenshots/s2-post-detail-signed-in.png` | Published post page signed in, with comment form, counter, and owner comment delete control | 1440×2464 |

The signed-in captures were taken after logging in as the seeded demo author `adaeze.okafor@example.com` (local demo password `password`). No `.env` values, credentials, tokens, or secrets appear in any screenshot. The 15-screenshot `s2-*` set inherited in structure from the reference was regenerated for this project; `s2-posts-page-2.png`, `s2-register-validation.png`, and `s2-forbidden-403.png` were added for this project to show pagination, a genuine server-side validation state, and the 403 page. The two homepage files were refreshed after homepage pagination was added.

## 11. Notes and issues observed during this project's verification

1. **`php artisan serve` binding in the non-interactive shell** — the Laravel serve command did not bind reliably in the automation shell, so live verification and screenshots used the equivalent direct PHP built-in server with Laravel's router script. In a normal interactive terminal `php artisan serve` is the standard start command, as documented in the README.
2. **Testing-database reseed required after tests/captures** — `php artisan test` wipes `tau_sen305_joel_blog_testing` via `RefreshDatabase`, and live checks create rows there. The testing database was reset with `migrate:fresh --seed --force` (guarded to the testing database) before capturing screenshots and after each verification run so the captured pages show the seeded baseline.
3. **Screenshot overflow measurement** — the capture helper records the document's horizontal overflow on every page and logs the dimensions, title, and URL of each PNG. All 18 captures reported `overflow=0px`.
4. **Additional screenshots added without fabricating states** — the validation screenshot was produced by disabling browser-native validation in the page and submitting invalid values so the server returned the real validation response; the 403 screenshot was produced by navigating as one seeded author to another author's post edit form; the pagination screenshot requests page 2 directly from the seeded data.
5. **Post-audit homepage pagination correction** — the original homepage used `take(6)->get()` (a fixed latest-six list). It now uses `paginate(6)->withQueryString()` and renders the shared pagination component directly on `/`; two feature tests were added to `PublicSiteTest` (six-per-page with page-two difference and draft/future exclusion, plus the empty state). The desktop/mobile homepage screenshots were refreshed from the running project after this change.

## 12. Limitations (web layer)

- **No category management UI** — categories are seeded data only; no create/edit/delete screens exist (by design, matching the reference scope).
- **No comment editing or comment pagination** — comments can be created and owner-deleted only.
- **Plain-text post bodies and comments** — no rich-text editor and no image uploads; the schema has no image column.
- **No password reset, email verification, profile management, or admin panel.**
- **No frontend build pipeline** — assets are included directly under `public/`; no npm/Vue/React is used.
- **Screenshots and live checks ran against the testing database**, not the application database; the application database remains at the seeded baseline.
- **Local-only Git** — the local Git repository is on `main` under Joel's confirmed local identity; no remote is configured and nothing has been pushed or published (see `README.md`).
