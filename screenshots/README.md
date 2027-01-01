# Screenshots and Evidence — Index and Capture Method

- **Project:** TAU-SEN 305 Blog Platform — Joel Olubusoro Igbekele (`24/10MSS050`)
- **Capture date:** 1 January 2027
- **Application:** this project (`tau-sen305-joel-blog`), running locally at `http://127.0.0.1:8000`
- **Database used for captures:** `tau_sen305_joel_blog_testing` (testing database), reset and re-seeded to its baseline afterwards. The application database `tau_sen305_joel_blog` was not used for screenshots.
- **Total images:** **34** — 18 web interface screenshots (`screenshots/*.png`) and 16 API evidence captures (`screenshots/api/*.png`).

All images were generated from **this project's running application**. None were copied from the reference project and none were edited to fabricate a result.

## 1. How the web screenshots were captured

- **Tool:** headless Google Chrome 159 driven over the Chrome DevTools Protocol by a temporary Node.js v26.15.0 script kept in a temporary folder **outside the repository**. The script is not part of the application and is not committed.
- **Server:** the Laravel application served by PHP 8.4.29's built-in server on `127.0.0.1:8000`, started with a temporary `auto_prepend_file` helper (also outside the repository) that forces the runtime database connection to `tau_sen305_joel_blog_testing`. A pre-capture probe confirmed the server was writing only to the testing database.
- **Viewports:** desktop `1440×1000`; the mobile capture used `390×844`. Every capture is full-page.
- **Quality check recorded by the script for each page:** page title, URL, image dimensions, and horizontal overflow (`document.documentElement.scrollWidth - clientWidth`). **All 18 captures reported `overflow=0px`.**
- **States captured:** guest pages, pagination (`/posts?page=2`), combined search + category filter, a real server-side validation failure on registration (browser validation disabled, invalid values submitted, server returned errors with old input retained), the custom 404 page for a draft slug, the custom 403 page for a non-owner edit attempt, and signed-in dashboard/post pages as the seeded demo author `adaeze.okafor@example.com` (local demo password `password`).
- **Secret hygiene:** no `.env` value, database password, application key, JWT secret, or token appears in any image. The only credentials typed were the seeded demo account on the local login form, and no password field is displayed in the captured frames.

### Web screenshot index (18 files in `screenshots/`)

| File | Page / state shown | URL path | Image size |
| --- | --- | --- | --- |
| `s2-home-page.png` | Public homepage as a guest (desktop), showing six published posts and pagination controls (refreshed after pagination correction) | `/` | 1440×2530 |
| `s2-home-mobile.png` | Public homepage as a guest (mobile), showing six published posts and previous/next pagination controls (refreshed after pagination correction) | `/` | 390×5071 |
| `s2-posts-index.png` | Articles listing, first page | `/posts` | 1440×1582 |
| `s2-posts-page-2.png` | Articles listing, second page (pagination state) | `/posts?page=2` | 1440×1582 |
| `s2-posts-search-filter.png` | Articles listing with combined search and category filter | `/posts?search=study&category=education` | 1440×1164 |
| `s2-post-detail.png` | Published post detail as a guest, with comments visible | `/posts/what-makes-laravel-a-productive-php-framework` | 1440×2214 |
| `s2-categories.png` | Categories directory with published post counts | `/categories` | 1440×1000 |
| `s2-category-posts.png` | Single category page | `/categories/technology` | 1440×1002 |
| `s2-login.png` | Login form | `/login` | 1440×1073 |
| `s2-register.png` | Registration form | `/register` | 1440×1247 |
| `s2-register-validation.png` | Registration form after an invalid submission: server-side validation errors and retained old input | `/register` (after POST) | 1440×1548 |
| `s2-draft-404.png` | Custom 404 page for a draft post slug | `/posts/cybersecurity-habits-every-student-should-practice` | 1440×1000 |
| `s2-forbidden-403.png` | Custom 403 page shown when one author opens another author's post edit form | `/dashboard/posts/2/edit` | 1440×1000 |
| `s2-dashboard.png` | Signed-in author dashboard with live statistics | `/dashboard` | 1440×1161 |
| `s2-dashboard-posts.png` | My Posts listing with status badges, edit links, and delete controls | `/dashboard/posts` | 1440×1112 |
| `s2-post-create.png` | Create-post form | `/dashboard/posts/create` | 1440×1523 |
| `s2-post-edit.png` | Edit-post form with existing values | `/dashboard/posts/1/edit` | 1440×1695 |
| `s2-post-detail-signed-in.png` | Published post detail signed in, with comment form, character counter, and owner comment delete control | `/posts/what-makes-laravel-a-productive-php-framework` | 1440×2464 |

Notes on coverage:

- The web set is the inherited 15-screen structure (home desktop/mobile, listing, search/filter, post detail guest/signed-in, categories/category, login/register, draft 404, dashboard, my posts, create, edit) **plus three captures added for this project**: pagination (`s2-posts-page-2.png`), validation state (`s2-register-validation.png`), and forbidden/403 state (`s2-forbidden-403.png`). The desktop and mobile homepage captures were refreshed after the homepage pagination correction; both show six cards and the pagination control with `overflow=0px`.
- Comments are visible on `s2-post-detail.png` and `s2-post-detail-signed-in.png`; the owner-only delete control is shown on `s2-post-detail-signed-in.png`.
- The signed-in comment/owner views and the demo dashboard are against the seeded testing database, so some seeded authors are shown in the demonstration data; the signed-in account is the seeded demo author Adaeze Okafor.

## 2. How the API evidence captures were made

**Important:** these 16 images are **not** Postman or Thunder Client screenshots. Postman is not installed. Thunder Client 3.3.0 **is installed** as a VS Code extension, but genuine Thunder Client captures were not completed for this project, so the retained API images are the real-HTTP evidence-console captures documented below. No image claims to be from Postman or Thunder Client.

The 16 API images in `screenshots/api/` were generated with a **local live HTTP evidence console**:

1. A temporary Node.js script outside the repository sent real HTTP requests to this project's running Laravel server on `127.0.0.1:8000` (pinned to the testing database) and recorded the genuine status code, response time, and JSON request/response bodies for each case.
2. The recorded real pairs were written into a temporary local HTML page titled "TAU-SEN 305 Blog · API Evidence", labelled as captured from the running application, with JWT values and password fields masked. The page explicitly states: *"Genuine HTTP request/response recorded immediately before this capture from Joel Olubusoro Igbekele's running TAU-SEN 305 Blog on the local development server. JWT values are hidden in this evidence view; no passwords, API secrets or .env values are shown."*
3. Headless Google Chrome rendered that page at a 1366px-wide viewport and saved each full-page PNG.

During the live sequence the capture script passed **36 assertions** across the cases (for example: login returned JWT metadata and hid credentials; refresh issued a different three-part token and the old token was rejected; non-owner update/delete returned 403 with the standard authorisation message; owner deletes returned 204 and the record was gone; validation returned 422). Failure cases (401, 403, 404, 422) show the real error responses returned by the server.

After the capture the testing database was reset and re-seeded to baseline (6 users, 8 categories, 18 posts, 36 comments); the main database stayed at the same baseline throughout.

**Thunder Client limitation:** Thunder Client 3.3.0 was verified as installed in VS Code (`rangav.vscode-thunder-client`), and the importable collection/environment can be loaded there. A complete 16-case genuine Thunder Client capture session was not completed in this pass because reliable GUI capture automation was not practical on this workstation; the existing real-HTTP console captures are therefore retained and clearly labelled instead of being misrepresented as API-client screenshots. A future capture should use a fresh collection/environment, a single testing-database server, manual variables/fresh JWTs (the free plan blocks collection scripts), and masked credentials.

### API evidence index (16 files in `screenshots/api/`)

| File | Request / case shown | Outcome | Image size |
| --- | --- | --- | --- |
| `s3-api-auth-login-200.png` | `POST /api/v1/auth/login` | 200 with JWT metadata and safe user | 1366×901 |
| `s3-api-auth-me-200.png` | `GET /api/v1/auth/me` with Bearer token | 200 safe account | 1366×900 |
| `s3-api-auth-refresh-200.png` | `POST /api/v1/auth/refresh` | 200 with a new token | 1366×900 |
| `s3-api-unauthorized-401.png` | `GET /api/v1/auth/me` with the old token after refresh | 401 Unauthorized | 1366×900 |
| `s3-api-post-view-by-id-200.png` | `GET /api/v1/posts/{id}` | 200 public post detail | 1366×1714 |
| `s3-api-my-posts-200.png` | `GET /api/v1/my/posts` | 200 owner's posts | 1366×2055 |
| `s3-api-post-create-201.png` | `POST /api/v1/posts` | 201 created post owned by token user | 1366×1186 |
| `s3-api-post-update-200.png` | `PUT /api/v1/posts/{id}` as owner | 200 updated, ownership kept | 1366×1186 |
| `s3-api-post-update-403.png` | `PUT /api/v1/posts/{id}` as another user | 403 Forbidden | 1366×900 |
| `s3-api-post-delete-403.png` | `DELETE /api/v1/posts/{id}` as another user | 403 Forbidden, post intact | 1366×900 |
| `s3-api-post-delete-204.png` | `DELETE /api/v1/posts/{id}` as owner | 204 No Content; public detail then 404 | 1366×900 |
| `s3-api-comment-create-by-post-id-201.png` | `POST /api/v1/posts/{id}/comments` | 201 comment, author from JWT | 1366×900 |
| `s3-api-comment-delete-403.png` | `DELETE /api/v1/comments/{id}` as another user | 403 Forbidden, comment intact | 1366×900 |
| `s3-api-comment-delete-204.png` | `DELETE /api/v1/comments/{id}` as comment owner | 204 No Content; counts agree | 1366×900 |
| `s3-api-validation-422.png` | `POST /api/v1/posts` with invalid payload | 422 Unprocessable Content with field errors | 1366×900 |
| `s3-api-logout-200.png` | `POST /api/v1/auth/logout`, then reuse the token | 200 logged out; token then 401 | 1366×900 |

No full JWT, database password, `JWT_SECRET`, application key, or `.env` content is visible in any API image.

## 3. Naming guide

- `s2-*.png` — Session 2 (web application) screenshots in `screenshots/`. The prefix `s2-` follows the inherited naming convention; the three additional captures use the same pattern.
- `s3-api-*.png` — Session 3 (REST API) evidence captures in `screenshots/api/`. Names follow `s3-api-<resource>-<action>-<status>.png`, e.g. `s3-api-post-update-403.png` or `s3-api-comment-delete-204.png`.
- No screenshot from the reference project is included; obsolete reference-identity images were not copied or kept.

## 4. Re-creating the captures

The capture scripts are temporary helpers outside the repository. To reproduce the evidence later:

1. Confirm MySQL is running and the testing database exists with the seeded baseline (6 users, 8 categories, 18 posts, 36 comments).
2. Start **one** PHP server on port 8000 pinned to the testing database, or temporarily point test traffic at the testing database so the application database is never written to. Confirm there is a single listener on the port before sending traffic.
3. For web screenshots: drive headless Chrome over the DevTools Protocol, set the desktop/mobile viewport, visit each URL in the index above, wait for load, check horizontal overflow is 0px, and save full-page PNGs.
4. For API evidence: record real request/response pairs from the running API, mask JWTs and passwords, render them in the evidence console page, and screenshot it at 1366px width. Do not represent these as Postman or Thunder Client screenshots. If genuine Thunder Client screenshots are required later, install/use Postman or the installed Thunder Client 3.3.0 in VS Code, import `docs/api_collection.json` with a fresh environment, send the 16 cases manually (the free plan blocks collection scripts, so set variables and tokens manually), and save unedited 1366×768 screenshots with no tokens or passwords visible.
5. After capturing, stop the server, reset and re-seed the testing database (`DB_DATABASE=tau_sen305_joel_blog_testing`, confirm the resolved database name, then `php artisan migrate:fresh --seed --force`), and remove any temporary environment variables.
6. Never include real credentials, tokens, `.env` contents, or personal data in screenshots.
