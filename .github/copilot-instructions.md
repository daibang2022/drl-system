## Purpose
This file helps AI coding agents get productive quickly in this Laravel application. It documents the app's high-level architecture, the primary developer workflows (build, dev, test), project-specific conventions, and useful code pointers to reference while making changes.

## Quick facts
- Framework: Laravel (project skeleton, composer.json requires "laravel/framework" ^12). PHP >= 8.2.
- Frontend: Vite + Tailwind + Alpine. JS scripts live in package.json ("dev" -> `vite`, "build" -> `vite build`).
- Auth/API: Laravel Sanctum is installed (see `composer.json`).
- Tests: PHPUnit + `php artisan test`. Tests located under `tests/`.

## Fast local setup (discoverable via composer scripts)
Prefer the bundled composer scripts in `composer.json`.

- Full setup (composer + php + npm + migrations + build):

  composer run-script setup

- Start development (serves app, queue worker, log collector, and vite dev):

  composer run-script dev

- Run tests:

  composer run-script test

Notes: scripts are defined in `composer.json` under "scripts". The `dev` script runs multiple processes using `concurrently` (php artisan serve, queue listener, pail and vite). On Windows Powershell you can still use these scripts via Composer/Node as shown above.

## Big-picture architecture & common flows
- Monolithic Laravel MVC app. Key folders:
  - `app/Http/Controllers/` — main controllers (many live under `Admin/` for admin features).
  - `app/Models/` — Eloquent models (e.g., `AssessmentPeriod`, `AssessmentResult`).
  - `routes/web.php` — primary UI routes (contains review/approve/final prefixes and admin routes).
  - `routes/api.php` — API endpoints (uses `auth:sanctum`).
  - `resources/` — frontend assets and views built by Vite.

- Approval flow (explicit example):
  - Self assessment: GET/POST `/periods/{period}/self` handled by `SelfUiController` (see `routes/web.php`).
  - Evidence upload: POST `/periods/{period}/self/{assessment}/evidence` => `EvidenceController@store`.
  - Confirmation: GET/POST `/periods/{period}/result/confirm` => `ResultConfirmController`.
  - Review/approval: three-tier approval routes live under prefixes `review/` (Chi đoàn), `approve/` (Liên chi), and `final/` (Đoàn trường). Controllers: `ChiDoanReviewController`, `LienChiReviewController`, `DoanTruongReviewController`.

- Important route/middleware patterns to watch for (search for these exact strings):
  - `ensure.period.open` and `ensure.dept.activated` — used to gate period-specific actions.
  - `can:is-chi-doan`, `can:is-lien-chi`, `can:is-doan-truong` — Gate-based RBAC checks used throughout routes.

## Project-specific conventions and patterns
- Vietnamese domain vocabulary appears in many names (ChiDoan, LienChi, DoanTruong). When editing, keep naming consistent with these terms.
- Admin controllers are grouped under `app/Http/Controllers/Admin/` and routes are under `admin` prefix in `routes/web.php`.
- Use route-model binding in controllers — many routes accept `{period}` and `{user}` and expect Eloquent models.
- Background/long-running work: project runs `php artisan queue:listen` in dev. When adding queued jobs, ensure queue configuration and the listener are respected.

## Tests, debug helpers, and safety
- Tests live in `tests/Feature` and `tests/Unit`. Run with `composer run-script test` (uses `php artisan test`).
- Debug routes: `routes/web.php` requires `debug_ghost.php`. Be careful not to leave debug helpers enabled when preparing PRs for production.

## Integration points and deps
- Composer dependencies (see `composer.json`): Laravel Breeze (auth scaffolding), Sanctum, doctrine/dbal (used for schema operations), pail/pint for logging/formatting.
- Frontend deps in `package.json`: vite, tailwindcss, alpinejs, axios, laravel-vite-plugin.
- Exports: `ReportController` supports `exportExcel` and `exportPdf` routes — check for any additional libraries used for file generation.

## Useful quick references for an AI agent
- If you need to find where approvals are implemented, search for: `ChiDoanReviewController`, `LienChiReviewController`, `DoanTruongReviewController`.
- To find period gating logic, search for middleware identifiers: `ensure.period.open` and `ensure.dept.activated`.
- For permission checks, search for `can:is-` to find gate usage and relevant policy classes.
- For background tasks and logs, look at composer "dev" script (uses `php artisan queue:listen` and `php artisan pail`).

## Editing rules for agents (concrete, repo-specific)
- Prefer changing controllers/services over directly altering views for logic changes. Controllers in `app/Http/Controllers/` are the canonical place for request handling.
- When changing DB schema, add a migration under `database/migrations` and, if needed, update seeds in `database/seeders`.
- When modifying routes, update `routes/web.php` (or `routes/api.php` for API changes) and ensure middleware and gate names remain consistent.

## Where to look next (high-value files)
- `routes/web.php` — shows the application's route structure and middleware usage.
- `app/Http/Controllers/*` and `app/Http/Controllers/Admin/*` — main behavior implementation.
- `app/Models/AssessmentPeriod.php`, `app/Models/AssessmentResult.php` — domain models for scoring flow.
- `composer.json` and `package.json` — scripts you can run for setup/dev/test.

---
If any of these areas look incomplete or you'd like the file to emphasize other parts (examples of controller methods, policy names, or CI commands), tell me what to add and I will update this file.
