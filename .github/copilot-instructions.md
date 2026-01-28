# Copilot / AI agent instructions for this repo

Short, actionable notes to help an AI contributor get productive quickly.

Big picture
- Monolithic PHP web app with a public site (static + front-end JS) and an admin panel (server-rendered PHP).
- Public site root: [aman-yemen](aman-yemen) (assets in `js/` and `css/`).
- Admin panel: [admin](admin) — pages like `index.php`, `news.php`, `reports.php` are server-rendered and rely on `utils/` helpers.
- JSON APIs: [api](api) (single-file endpoints such as `api/news.php`, `api/dashboard.php`, `api/settings.php`).
- Shared utilities/config: [utils](utils) and [config/database.php](config/database.php). DB schema is in [database/schema.sql](database/schema.sql).

Key patterns & conventions (must follow)
- Response helpers: Two conventions exist — use the helper already used by the file you edit.
  - `sendResponse` / `successResponse` / `errorResponse` are in `utils/functions.php` and used by many `api/*.php` files.
  - `jsonResponse` appears in `config/database.php` and is used by some legacy APIs (e.g., `api/news.php`).
- DB variables: Use the variable already in the file — either `$pdo` (modern, PDO) or `$conn` (legacy). Prefer prepared statements.
- Auth: Admin session-based auth lives in `utils/auth_middleware.php` and `api/auth.php`. API token auth is validated via `requireApiAuth` in `utils/functions.php`. Some endpoints accept cookie `admin_token` OR `Authorization: Bearer <token>` — follow the file's pattern.
- API routing: Single-file endpoints use an `action` GET param to dispatch behaviors (e.g., `api/settings.php?action=update`). Match the existing dispatcher style.

Developer workflows (how to run & debug locally)
- Quick static dev server (for PHP static checks):
  ```bash
  php -S localhost:8000 -t .
  ```
  Then visit `http://localhost:8000/aman-yemen/` and `/admin`.
- Database: default DB name `aman_yemen`. Import [database/schema.sql](database/schema.sql) into MySQL for full behavior.

Project-specific examples
- DB query pattern using `$pdo` (copy this style):
  ```php
  $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  ```
- JSON success response (use where `utils/functions.php` helpers are loaded):
  ```php
  successResponse(['id' => $id], 'Created', 201);
  ```

Integration points & gotchas
- Two response systems coexist — do NOT mix them in a single file. Prefer the helper already in use by that file.
- Two DB variable styles mean search-and-follow: when adding queries, pick `$pdo` or `$conn` to match the file.
- Session vs token auth differences: check `api/*` files to see which auth they expect. `utils/auth_middleware.php` is authoritative for admin sessions.
- Front-end assets reference paths under `aman-yemen/` for public site, and top-level `js/` and `css/` for admin scripts.

Testing & debugging tips
- Reproduce session issues by checking `utils/auth_middleware.php` and cookies `admin_token` in the browser devtools.
- For DB issues, verify the PDO options in [config/database.php](config/database.php) — exceptions are enabled.

When editing files
- Keep changes minimal and match local style. Use prepared statements. Avoid adding new global helpers unless you update all callers.
- Follow the file's error/response style and DB variable choice.

Key files to inspect when working
- [config/database.php](config/database.php)
- [utils/functions.php](utils/functions.php)
- [utils/auth_middleware.php](utils/auth_middleware.php)
- [api/news.php](api/news.php), [api/dashboard.php](api/dashboard.php), [api/settings.php](api/settings.php)
- [admin/index.php](admin/index.php) and [js/admin.js](js/admin.js)
- [database/schema.sql](database/schema.sql)

If you need more detail
- Tell me which area to expand (auth flow, example API change, or DB migrations) and I'll add concrete edit patterns and code snippets.

---
Keep this file concise and update when a cross-cutting change is made (response helper consolidation, DB wrapper changes, or auth flow updates).
# Copilot / AI agent instructions for this repo

Short, actionable notes to help an AI contributor get productive quickly.

## Big picture
- Monolithic PHP web app with a public site and an admin panel. Key areas:
  - Public site and assets: root and `aman-yemen/` (front-end JS in `js/`, CSS in `css/`).
  - Admin panel (server-rendered PHP): `admin/` (pages like `index.php`, `news.php`, `reports.php`).
  - JSON APIs used by admin/front-end: `api/` (e.g. `api/news.php`, `api/dashboard.php`, `api/settings.php`).
  - Shared utilities and config: `utils/` and `config/`.
  - Database schema: `database/schema.sql` (DB name configured in `config/database.php`).

## Architectural patterns & gotchas
- Two response helper conventions coexist:
  - `sendResponse` / `successResponse` / `errorResponse` in `utils/functions.php` (used by most `api/*.php`).
  - `jsonResponse` and helpers are defined in `config/database.php` and used by `api/news.php`.
  AI edits should prefer the pattern used by the file being modified to avoid mixing helpers.

- Two DB variable styles exist:
  - `$pdo` (PDO instance used in many `api/*.php` files). Example: `api/news.php`.
  - `$conn` (used in legacy helpers in `utils/*.php` and some admin pages).
  When adding queries, follow the variable already used in that file.

- Auth patterns:
  - Admin session-based auth lives in `utils/auth_middleware.php` and `api/auth.php` (session + cookies).
  - API token auth expects `Authorization: Bearer <token>` and is validated in `utils/functions.php` (`requireApiAuth`).
  - Some endpoints accept either cookie `admin_token` or `Authorization` header (see `api/news.php` checkAuth()).

- API routing style: single-file endpoints use HTTP method + `action` GET param (e.g. `api/settings.php?action=update`). Follow that convention when adding features.

## Key files to inspect when making changes
- [config/database.php](config/database.php) — PDO connection, fallback helpers used by some APIs
- [utils/functions.php](utils/functions.php) — central helpers: `sendResponse`, `sanitize`, `fetchAll`, token helpers
- [utils/auth_middleware.php](utils/auth_middleware.php) — session lifecycle, `requireAdminAuth`, `createAdminSession`
- [api/news.php](api/news.php) — example CRUD API that uses `$pdo` and `jsonResponse`
- [api/dashboard.php](api/dashboard.php) and [api/settings.php](api/settings.php) — examples of REST-like `action` dispatch
- [admin/index.php](admin/index.php) and `js/admin.js` — server-rendered admin pages and front-end interactions
- [database/schema.sql](database/schema.sql) — DB layout and important tables (`users`, `news`, `reports`, `settings`)

## Conventions & patterns to follow
- Keep response format compatible with the file's helper (`sendResponse` vs `jsonResponse`).
- Match DB variable (`$pdo` vs `$conn`) and error handling style in the target file. Use prepared statements.
- API endpoints generally:
  - Set `Content-Type: application/json; charset=utf-8` and return consistent JSON envelope.
  - Support CORS headers for API files (`Access-Control-Allow-*`).
  - Treat `action` query param as dispatcher; map HTTP methods to logical CRUD operations.

## Local dev & quick checks
- DB name used by default: `aman_yemen`. Check `config/database.php` for credentials.
- Minimal local run (for quick static/JS checks or PHP built-in server):
  - From repo root run: `php -S localhost:8000 -t .` then visit `http://localhost:8000/aman-yemen/` or `/admin`.
  - For full behavior, run under a LAMP stack (Apache/Nginx + PHP + MySQL) and import `database/schema.sql`.

## Testing and debugging tips
- Look for mixed helper usage when tracing bugs (e.g., `jsonResponse` vs `sendResponse`).
- Account/session bugs often originate in `utils/auth_middleware.php` and `api/auth.php`.
- Database related issues: check `config/database.php` for PDO options (exceptions enabled).

## Examples (copyable patterns)
- JSON success response (use `sendResponse` style):

```php
// use in files that include utils/functions.php
successResponse(['id' => $id], 'Created', 201);
```

- DB query using `$pdo` (pattern from `api/news.php`):

```php
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
```

## If you change global helpers
- Avoid duplicating response helpers. If you must consolidate `jsonResponse` and `sendResponse`, make a single change and run a quick search to update usages across `api/` and `utils/`.

---
If anything is unclear or you'd like more examples (auth flows, DB table references, or typical API request/response examples), tell me which area to expand and I'll iterate.
