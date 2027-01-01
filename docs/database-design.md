# Database Design — TAU-SEN 305 Blog Platform

- **Student:** Joel Olubusoro Igbekele (`24/10MSS050`)
- **Application database:** `tau_sen305_joel_blog`
- **Testing database:** `tau_sen305_joel_blog_testing`

This document explains the relational design in plain language for code review and the three-minute defence. The schema was inherited from the TAU-SEN 305 reference template `tau-sen305-holiday-24-10mss054` (see `README.md` for the template attribution) and verified on this project's own MySQL 8.4.9 / Laravel 12.78.0 environment. Sections 1–7 describe the schema as inspected in `tau_sen305_joel_blog` on 1 January 2027.

## 1. Overview

The application has four domain entities:

```text
User 1 ────< Post >──── 1 Category
 │              │
 │              │
 └──< Comment >─┘
```

- A **User** writes many **Posts** and many **Comments**.
- A **Category** groups many **Posts**.
- A **Post** belongs to one **User** and one **Category**, and receives many **Comments**.
- A **Comment** belongs to one **Post** and is written by one **User**.

All four tables use an auto-incrementing `id` primary key and Laravel `created_at` / `updated_at` timestamps.

## 2. Tables and columns

### `users` (Laravel standard table)

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto increment |
| `name` | `VARCHAR(255)` | Not null |
| `email` | `VARCHAR(255)` | Not null, unique |
| `email_verified_at` | `TIMESTAMP` | Nullable |
| `password` | `VARCHAR(255)` | Not null, bcrypt hash |
| `remember_token` | `VARCHAR(100)` | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Nullable (managed by Eloquent) |

### `categories`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto increment |
| `name` | `VARCHAR(100)` | Not null, unique |
| `slug` | `VARCHAR(120)` | Not null, unique |
| `created_at`, `updated_at` | `TIMESTAMP` | Nullable |

### `posts`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED` | Not null, foreign key → `users.id`, cascade delete |
| `category_id` | `BIGINT UNSIGNED` | Not null, foreign key → `categories.id`, restrict delete |
| `title` | `VARCHAR(255)` | Not null |
| `slug` | `VARCHAR(255)` | Not null, unique |
| `body` | `LONGTEXT` | Not null |
| `status` | `ENUM('draft', 'published')` | Not null, default `draft` |
| `published_at` | `TIMESTAMP` | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Nullable |

Additional index: `posts_status_published_at_index (status, published_at)`.

### `comments`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto increment |
| `post_id` | `BIGINT UNSIGNED` | Not null, foreign key → `posts.id`, cascade delete |
| `user_id` | `BIGINT UNSIGNED` | Not null, foreign key → `users.id`, cascade delete |
| `body` | `TEXT` | Not null |
| `created_at`, `updated_at` | `TIMESTAMP` | Nullable |

Foreign-key columns are indexed by MySQL because InnoDB requires an index on every foreign key.

## 3. Why these delete rules?

| Rule | Where | Reason |
| --- | --- | --- |
| `ON DELETE CASCADE` | `posts.user_id` | A post cannot exist without an author. Removing an author removes their content. |
| `ON DELETE RESTRICT` | `posts.category_id` | Categories are shared classification data. Deleting a category that still has posts would destroy or orphan useful content, so MySQL blocks it until the posts are moved or deleted. |
| `ON DELETE CASCADE` | `comments.post_id` | A comment has no context without its post. |
| `ON DELETE CASCADE` | `comments.user_id` | A comment cannot exist without its author. |

Because deleting a post cascades to its comments, and deleting a user cascades to that user's posts and comments, MySQL removes dependent rows atomically. The application does not need manual cleanup loops for those paths. Deleting a category that still has posts fails with a foreign-key error and the category remains intact.

## 4. Status and publication rules

- `status` is stored as a MySQL `ENUM('draft', 'published')` with default `draft`, so the database rejects any value outside the two allowed statuses.
- In PHP, `App\Enums\PostStatus` is a string-backed enum with cases `Draft = 'draft'` and `Published = 'published'`.
- `Post` declares `protected $attributes = ['status' => 'draft'];`, so a new model defaults to draft even before it is saved.
- `Post::casts()` casts `status` to `PostStatus` and `published_at` to a datetime object.
- A draft must have `published_at = null` (enforced by the seeders and factories; the schema keeps `published_at` nullable to support drafts).
- `Post::published()` returns posts where `status = published`, `published_at` is not null, and `published_at <= now()`. A future-dated published post is therefore hidden from the public scope until its publish time.
- `Post::draft()` returns posts where `status = draft`.

The `(status, published_at)` composite index supports public listing queries that filter by status and order or compare by publish date.

## 5. Uniqueness and integrity

- `users.email` is unique: two accounts cannot share an email address.
- `categories.name` is unique: two categories cannot share the same display name.
- `categories.slug` is unique: category URLs remain stable and unambiguous.
- `posts.slug` is unique: two articles cannot claim the same public URL.
- All four foreign keys are enforced by MySQL itself, so invalid IDs are rejected even if a bug bypasses Eloquent.
- `posts.user_id`, `posts.category_id`, `comments.post_id`, and `comments.user_id` are required (`NOT NULL`); a post or comment cannot be saved without its parents.
- The status column rejects any value that is not `draft` or `published`.

These constraints are enforced by MySQL and verified both by feature tests and by direct `information_schema` inspection.

## 6. Eloquent model map

| Model | File | Fillable attributes | Casts | Relationships |
| --- | --- | --- | --- | --- |
| `User` | `app/Models/User.php` | `name`, `email`, `password` | `email_verified_at` → datetime, `password` → hashed | `posts()`, `comments()` |
| `Category` | `app/Models/Category.php` | `name`, `slug` | none | `posts()` |
| `Post` | `app/Models/Post.php` | `user_id`, `category_id`, `title`, `slug`, `body`, `status`, `published_at` | `status` → `PostStatus`, `published_at` → datetime | `user()`, `category()`, `comments()` |
| `Comment` | `app/Models/Comment.php` | `post_id`, `user_id`, `body` | none | `post()`, `user()` |

All models use standard **Laravel 12** `protected $fillable` properties to whitelist mass-assignable columns, and `User` uses `protected $hidden = ['password', 'remember_token']` to keep sensitive attributes out of array/JSON serialisation. Attributes such as `id`, `created_at`, `updated_at`, and `email_verified_at` are therefore protected from mass assignment.

Both `Category` and `Post` register a `saving` model hook that runs the slug through `Str::slug()`. When the slug is left blank, the hook generates it from the category `name` or post `title`. This keeps stored slugs URL-safe while still allowing tests to supply an explicit slug.

## 7. Factories and seeder flow

### Seeder order and repeatability

`DatabaseSeeder` calls the four seeders in this order: `CategorySeeder`, `UserSeeder`, `PostSeeder`, `CommentSeeder`.

The seeders use **curated data** keyed on stable unique values and write with `updateOrCreate` / `firstOrCreate`, so re-running `php artisan db:seed` never creates duplicates:

| Seeder | Records created on a clean database | Recorded rows | Stable key | Behaviour on rerun |
| --- | --- | --- | --- | --- |
| `CategorySeeder` | 8 | 8 | `slug` | `updateOrCreate` refreshes the name of each existing category |
| `UserSeeder` | 6 | 6 | `email` | `firstOrCreate` reuses each existing account; fills `email_verified_at` only if it is null |
| `PostSeeder` | 18 | 18 | `slug` | `updateOrCreate` refreshes author, category, title, body, status, and publish date |
| `CommentSeeder` | 36 | 36 | `post_id` + `user_id` + `body` | `firstOrCreate` reuses each existing comment |

- The 8 seeded categories are Technology, Education, Career Development, Research & Innovation, Campus Life, Health & Wellness, Business & Entrepreneurship, and Culture & Arts.
- The 6 seeded users are fictional authors with verified `@example.com` addresses. Every account's development password is `password`, stored as a bcrypt hash through the `hashed` cast.
- The 18 seeded posts are 14 published posts with past `published_at` dates and 4 drafts with `published_at = null`. Every author and every category has at least one post.
- The 36 seeded comments are attached to the 14 published posts (2–3 comments each). A user never comments on their own post.

In this project, two extra `php artisan db:seed --force --no-interaction` runs against `tau_sen305_joel_blog_testing` left the counts at **6 users / 8 categories / 18 posts / 36 comments** and the maximum IDs at **6** (users) and **18** (posts). The feature test `test_seeders_can_run_repeatedly_without_creating_duplicates` seeds twice more inside the test and asserts the same counts and IDs.

### Factories

The factories are independent random data builders used by tests and demos; the seeders do not depend on them (that is what makes seeding deterministic and repeat-safe).

| Factory | Default behaviour |
| --- | --- |
| `CategoryFactory` | Picks a realistic category name and appends a unique four-digit number, producing a distinct name and slug that cannot collide with seeded categories. |
| `UserFactory` | Creates a verified user with a unique safe email and a shared hashed `password`; `unverified()` is available. |
| `PostFactory` | Creates an article with a unique slug and multi-paragraph body; 75% are published with a past `published_at`. `published()` and `draft()` states are explicit. |
| `CommentFactory` | Creates a comment on a newly created published post with a realistic response body. |

## 8. Verification in this project

- **Feature tests:** the schema, constraints, relationships, scopes, seeders, and factories are covered by 16 feature tests in `tests/Feature/BlogFoundationTest.php`, which passed as part of the final 156-test / 2,008-assertion run recorded in `README.md`.
- **Direct inspection of `tau_sen305_joel_blog` (1 January 2027):** all 12 tables are InnoDB with collation `utf8mb4_unicode_ci`; the four application foreign keys exist with the delete rules in section 3 — `posts.user_id` CASCADE, `posts.category_id` RESTRICT, `comments.post_id` CASCADE, `comments.user_id` CASCADE; unique indexes `users_email_unique`, `categories_name_unique`, `categories_slug_unique`, `posts_slug_unique`; index `posts_status_published_at_index (status, published_at)`; `posts.status` is `enum('draft','published')` NOT NULL default `draft`; `posts.body` is `longtext`.
- **Baseline data:** `tau_sen305_joel_blog` holds 6 users, 8 categories, 18 posts (14 published, 4 drafts), and 36 comments. `tau_sen305_joel_blog_testing` holds the same seeded baseline after reseeding.
- **Seeder reruns:** two extra seed runs against the testing database left counts and maximum IDs unchanged (see section 7).

The foundation record, including the project's personalisation and verification notes, is in [`docs/session-1.md`](session-1.md).
