# Session 1 — Foundation: Implementation and Verification Record

- **Course:** TAU-SEN 305 — Advanced Web Application Development
- **Student:** Joel Olubusoro Igbekele
- **Matric number:** `24/10MSS050`
- **Project folder:** `tau-sen305-joel-blog`
- **Application database:** `tau_sen305_joel_blog`
- **Testing database:** `tau_sen305_joel_blog_testing`
- **Record date:** 1 January 2027

This record documents the Session 1 foundation as it exists in this project, what was personalised for this project, and what was actually verified on this project's own environment. Nothing below is reported as passing without a recorded run on this project.

## 1. Template attribution

The Session 1 foundation was **not written from scratch for this project**. It was inherited from the completed TAU-SEN 305 reference template `tau-sen305-holiday-24-10mss054` (Git HEAD at reuse: `a01106ae5c1d6ceff4e95a61847abad507a5bc96`), whose 151 tracked files were exported with `git archive` into this folder. The reference's `.git`, `.env`, `vendor/`, `node_modules/`, and original `screenshots/` were not copied.

What was done for this project at the foundation layer:

- Created new local databases `tau_sen305_joel_blog` and `tau_sen305_joel_blog_testing` (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) and a dedicated MySQL account `tau_sen305_joel` granted privileges only on those two databases.
- Personalised `.env.example` (`DB_DATABASE=tau_sen305_joel_blog`, `DB_USERNAME=tau_sen305_joel`) and `phpunit.xml` (`DB_DATABASE=tau_sen305_joel_blog_testing` with `force="true"`).
- Created a project-local `.env` (ignored by Git) with a fresh `APP_KEY`, a fresh `JWT_SECRET`, and the local database password. No reference secret or `.env` was opened or reused.
- Installed PHP dependencies with `composer install`, migrated and seeded the databases, and verified the foundation on this environment. The footer identity change is a Session 2 view file (`resources/views/partials/footer.blade.php`).

No Session 1 code, migration, model, factory, seeder, or test was rewritten for this project. The feature code is the reference implementation reused under the template arrangement described in `README.md`.

## 2. Environment verified for this project

| Component | Verified value |
| --- | --- |
| Operating system | Windows 11 Pro 10.0.26100 (x64) |
| PHP | 8.4.29 (`php artisan about`) |
| Laravel | 12.78.0 (`php artisan about`) |
| Composer | 2.11.4 |
| MySQL | 8.4.9 (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) |
| PHPUnit | 11.5.58 (`php artisan test`) |
| Laravel Pint | 1.33.0 |
| Git | 2.56.0.windows.4 (no repository initialised yet — see section 7) |
| Application name | `TAU-SEN 305 Blog` |
| Timezone / locale | `Africa/Lagos` / `en` |
| App URL | `http://localhost:8000` |
| Cache / queue / session drivers | `database` / `database` / `database` |

`.env` (ignored) holds the local database credentials and keys. `.env.example` carries only placeholders.

## 3. What the Session 1 foundation contains

### 3.1 Schema (MySQL, InnoDB)

| Table | Contents |
| --- | --- |
| `users` | Laravel standard users table; unique `email`; hashed `password`; `remember_token`; timestamps. |
| `categories` | `name` VARCHAR(100) **unique**, `slug` VARCHAR(120) unique, timestamps. |
| `posts` | `user_id` FK → `users.id` CASCADE; `category_id` FK → `categories.id` RESTRICT; `title`; unique `slug`; `body` LONGTEXT; `status` ENUM(`draft`,`published`) default `draft`; nullable `published_at`; index `(status, published_at)`; timestamps. |
| `comments` | `post_id` FK → `posts.id` CASCADE; `user_id` FK → `users.id` CASCADE; `body` TEXT; timestamps. |

Framework tables present: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `migrations`. The four domain tables are `users`, `categories`, `posts`, and `comments`.

`php artisan migrate:status` against `tau_sen305_joel_blog` shows all six migrations run in batch 1:

| Migration | Status |
| --- | --- |
| `0001_01_01_000000_create_users_table` | Ran |
| `0001_01_01_000001_create_cache_table` | Ran |
| `0001_01_01_000002_create_jobs_table` | Ran |
| `2026_12_28_000001_create_categories_table` | Ran |
| `2026_12_28_000002_create_posts_table` | Ran |
| `2026_12_28_000003_create_comments_table` | Ran |

Direct `information_schema` inspection of `tau_sen305_joel_blog` on 1 January 2027 confirmed:

- All 12 tables are **InnoDB** with collation `utf8mb4_unicode_ci`.
- All four foreign keys exist: `posts.user_id → users.id` **CASCADE**; `posts.category_id → categories.id` **RESTRICT**; `comments.post_id → posts.id` **CASCADE**; `comments.user_id → users.id` **CASCADE**.
- Unique indexes: `users_email_unique`, `categories_name_unique`, `categories_slug_unique`, `posts_slug_unique`.
- Non-unique index: `posts_status_published_at_index (status, published_at)`, plus the foreign-key indexes.
- `posts.status` is `enum('draft','published')`, NOT NULL, default `draft`; `posts.body` is `longtext` NOT NULL.

The full design rationale is in [`docs/database-design.md`](database-design.md).

### 3.2 Models and enum

- `App\Models\User` — `$fillable = ['name', 'email', 'password']`, `$hidden = ['password', 'remember_token']`, casts `email_verified_at` → datetime and `password` → hashed; `posts()` and `comments()` relationships. In Session 3 the model also implements `JWTSubject`.
- `App\Models\Category` — `$fillable = ['name', 'slug']`; `posts()`; `saving` hook normalises/generates the slug with `Str::slug()`.
- `App\Models\Post` — `$fillable` for `user_id`, `category_id`, `title`, `slug`, `body`, `status`, `published_at`; default attribute `status = draft`; casts `status` → `PostStatus` and `published_at` → datetime; `user()`, `category()`, `comments()`; `published()` and `draft()` scopes; `saving` slug hook. Session 2 added `isPublished()`, `uniqueSlug()`, and `readingMinutes()`; Session 3 added a numeric route-binding guard.
- `App\Models\Comment` — `$fillable = ['post_id', 'user_id', 'body']`; `post()` and `user()`.
- `App\Enums\PostStatus` — string-backed enum: `Draft = 'draft'`, `Published = 'published'`.

### 3.3 Factories and seeders

- Factories: `CategoryFactory`, `UserFactory`, `PostFactory` (with `published()` and `draft()` states), `CommentFactory`. `CategoryFactory` appends a unique four-digit suffix so factory rows cannot collide with seeded categories.
- Seeders (in `DatabaseSeeder` order): `CategorySeeder` → `UserSeeder` → `PostSeeder` → `CommentSeeder`.
- Seeded baseline on a clean database: **6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments**.
- Repeat safety: `CategorySeeder` and `PostSeeder` use `updateOrCreate` keyed on `slug`; `UserSeeder` uses `firstOrCreate` keyed on `email`; `CommentSeeder` uses `firstOrCreate` keyed on `post_id` + `user_id` + `body`.

### 3.4 Health endpoint and routing baseline

- `GET /api/health` (named `api.health`) returns `{"application":"TAU-SEN 305 Blog","status":"ok"}`. It was verified live on this project with HTTP 200.
- Laravel's `/up` health route remains available.

## 4. What was actually executed and observed for this project

| # | Check | Command / method | Actual result on this project |
| --- | --- | --- | --- |
| 1 | PHP / Laravel / Composer versions | `php artisan about` | PHP 8.4.29, Laravel 12.78.0, Composer 2.11.4 |
| 2 | Composer manifest | `composer validate --no-check-publish` | `./composer.json is valid` |
| 3 | Dependency advisories | `composer audit --no-interaction` | `No security vulnerability advisories found.` (exit 0) |
| 4 | PHP dependencies installed | `composer install` | Completed; `vendor/` present and ignored (not part of the deliverable source) |
| 5 | Code style | `php vendor/bin/pint --test` | Passed (`{"tool":"pint","result":"passed"}`) |
| 6 | Migrations applied (main DB) | `php artisan migrate:status` | All six migrations show `Ran` (batch 1) |
| 7 | Schema inspection | `information_schema` queries with the MySQL client | 12 InnoDB tables, four FKs with the delete rules above, four unique indexes, `posts_status_published_at_index`, `status` enum and `body` longtext as designed |
| 8 | Main database baseline | MySQL `COUNT(*)` queries on `tau_sen305_joel_blog` | 6 users, 8 categories, 18 posts (14 published, 4 drafts), 36 comments; max user id 6, max post id 18 |
| 9 | Foundation feature tests | `php artisan test` (`tests/Feature/BlogFoundationTest.php`, 16 tests) | All 16 passed inside the final full run of **156 tests passed (2008 assertions)** (earlier Session 1 run: 154 tests / 1990 assertions before the homepage pagination tests were added) |
| 10 | Seeder idempotency (live) | Guarded `php artisan db:seed --force --no-interaction` twice against `tau_sen305_joel_blog_testing` | Before and after: 6 users / 8 categories / 18 posts / 36 comments; max user id 6, max post id 18. Main DB unchanged at the same baseline. |
| 11 | Health endpoint | HTTP `GET /api/health` on the running app | HTTP 200 `{"application":"TAU-SEN 305 Blog","status":"ok"}` |
| 12 | Route table | `php artisan route:list --except-vendor` | **37 routes** in the completed project: 19 web, `GET /api/health`, 17 `/api/v1` routes |

The 16 foundation tests in `tests/Feature/BlogFoundationTest.php` (all passing as part of the final 156-test suite) are:

1. `test_required_application_tables_and_columns_exist`
2. `test_seeders_create_realistic_sample_data_with_valid_relations`
3. `test_seeders_can_run_repeatedly_without_creating_duplicates`
4. `test_factories_create_valid_unique_records`
5. `test_eloquent_relationships_work_in_both_directions`
6. `test_published_and_draft_scopes_filter_posts`
7. `test_post_defaults_casts_and_url_friendly_slugs_work`
8. `test_mass_assignment_and_serialization_protection_are_active`
9. `test_passwords_are_hashed_automatically_on_the_user_model`
10. `test_unique_email_category_and_post_constraints_are_enforced_by_mysql`
11. `test_foreign_key_constraints_reject_orphan_records`
12. `test_status_column_only_accepts_draft_or_published`
13. `test_deleting_a_post_cascades_to_its_comments`
14. `test_deleting_a_category_with_posts_is_restricted`
15. `test_deleting_a_user_cascades_to_their_posts_and_comments`
16. `test_api_health_endpoint_responds_with_json`

The suite runs against `tau_sen305_joel_blog_testing` (set in `phpunit.xml` with `force="true"`), uses `RefreshDatabase`, and never touches `tau_sen305_joel_blog`.

## 5. Database account and isolation

- Application account: `tau_sen305_joel`@`127.0.0.1` and `tau_sen305_joel`@`localhost`.
- `SHOW GRANTS` confirms each account has `USAGE ON *.*` plus `ALL PRIVILEGES` on `tau_sen305_joel_blog.*` and `tau_sen305_joel_blog_testing.*` only.
- Connected as `tau_sen305_joel`, `SHOW DATABASES` lists only `information_schema`, `performance_schema`, `tau_sen305_joel_blog`, and `tau_sen305_joel_blog_testing`.
- A cross-database `SELECT` against the reference project's database as `tau_sen305_joel` fails with `ERROR 1142 (42000): SELECT command denied to user 'tau_sen305_joel'@'localhost' for table 'users'` (exit 1).

## 6. Reproducing the foundation checks

From the project root, with PHP, Composer, and MySQL on `PATH` and a prepared `.env`:

```bash
composer install
php artisan migrate
php artisan db:seed
php artisan migrate:status
php artisan test
php vendor/bin/pint --test
composer validate --no-check-publish
composer audit --no-interaction
```

To rebuild a database from scratch during development, confirm the resolved connection first and only then run `php artisan migrate:fresh --seed`. Never run `migrate:fresh` against a database whose data must be kept.

## 7. Repository, Git, and outstanding items

- **Local Git repository initialised on branch `main`** with the repository-local identity `Joel Olubusoro <sunnytimothy232@gmail.com>` (the global Git configuration was not modified). The completed files were committed in logical component groups on 1 January 2027; no earlier dates or reference commit history were invented. No remote is configured and nothing has been pushed or published.
- `.gitignore` excludes `.env`, other `.env.*` files except `.env.example`, `/vendor`, `/node_modules`, logs, caches (including `.phpunit.result.cache`), local SQLite files, temporary files, and build output. `.env` and `vendor/` remain untracked.
- The reference project `tau-sen305-holiday-24-10mss054` is read-only and unmodified (HEAD `a01106ae5c1d6ceff4e95a61847abad507a5bc96`).
- **Session 2 and Session 3 are complete in this project** (reused from the template and verified here); their records are in `docs/session-2.md` and `docs/session-3.md`.
