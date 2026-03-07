# Laravel MVP Implementation Tasks

This checklist translates the agreed mock analytics API scope into small, sequential Laravel tasks.

## Task 1: Initialize Laravel API Project
- Goal:
  - Create the base Laravel project and confirm local boot.
- Files likely affected:
  - `composer.json`
  - `.env.example`
  - `routes/api.php`
  - `bootstrap/app.php` or framework-equivalent bootstrap config
- Definition of done:
  - Laravel app starts locally.
  - `/api` route file is active and ready for endpoint registration.
  - Environment config is committed for local setup (without secrets).

## Task 2: Install and Configure Token Auth
- Goal:
  - Add bearer-token authentication for API routes.
- Files likely affected:
  - `composer.json`
  - `config/auth.php`
  - `app/Models/User.php`
  - auth package config/migration files
- Definition of done:
  - Token auth package is installed and configured.
  - Protected API route returns `401` when no/invalid bearer token is sent.
  - Token creation is available for login flow.

## Task 3: Create Models and Migrations
- Goal:
  - Create the four scoped entities and database schema.
- Files likely affected:
  - `app/Models/User.php`
  - `app/Models/Store.php`
  - `app/Models/DailyMetric.php`
  - `app/Models/HourlyMetric.php`
  - `database/migrations/*create_stores_table.php`
  - `database/migrations/*create_daily_metrics_table.php`
  - `database/migrations/*create_hourly_metrics_table.php`
- Definition of done:
  - Migrations run successfully on a clean database.
  - Tables and core columns exist for all four entities only.

## Task 4: Add Relationships and Access Control Basics
- Goal:
  - Add user-to-store assignment and enforce store ownership checks.
- Files likely affected:
  - `database/migrations/*create_store_user_table.php` (or equivalent mapping table)
  - `app/Models/User.php`
  - `app/Models/Store.php`
  - `app/Policies/*` or middleware/service used for store access checks
- Definition of done:
  - User-store assignment relation works.
  - Store-bound endpoint logic can reject unassigned store access with `403`.

## Task 5: Seed Demo User and Stores
- Goal:
  - Seed deterministic user/store fixtures from `docs/seed-data.md`.
- Files likely affected:
  - `database/seeders/DatabaseSeeder.php`
  - `database/seeders/UserSeeder.php`
  - `database/seeders/StoreSeeder.php`
  - `database/seeders/StoreUserSeeder.php` (if separate)
- Definition of done:
  - Demo user `student@example.com` exists with fixed credentials.
  - Stores `101-104` exist with fixed IDs/codes.
  - Demo user is assigned only to stores `101-103`.

## Task 6: Seed Daily Metrics
- Goal:
  - Seed required deterministic `DailyMetric` rows.
  - Seeder should be idempotent.
  - Seeder should be re-runnable.
  - Seeder should generate N rows based on config and .env variables. Default is 30
  - Seeder should generate the rows back in time, starting from date defined in config and .env. If no starting time is set, set to now()
- Files likely affected:
  - `database/seeders/DailyMetricSeeder.php`
  - `database/seeders/DatabaseSeeder.php`
- Definition of done:
  - All required daily rows from `docs/seed-data.md` are present.
  - Reseeding reproduces identical values (no randomization).

## Task 7: Seed Hourly Metrics
- Goal:
  - Seed required deterministic hourly footfall values.
  - Seeder should be idempotent.
  - Seeder should be re-runnable.
  - Seeder should generate N days based on config and .env variables. Default is 7
  - Seeder should generate the rows back in time, starting from date defined in config and .env. If no starting time is set, set to now()
- Files likely affected:
  - `database/seeders/HourlyMetricSeeder.php`
  - `database/seeders/DatabaseSeeder.php`
- Definition of done:
  - Required hourly fixtures for `metric=footfall` are present.
  - Partial-data scenario includes `null` hours in documented slots.
  - Hourly fixtures are deterministic across reseeds.

## Task 8: Implement Login Endpoint
- Goal:
  - Implement `POST /api/login` returning token + user payload.
- Files likely affected:
  - `routes/api.php`
  - `app/Http/Controllers/AuthController.php` (or equivalent)
  - request validation class for login (optional)
- Definition of done:
  - Valid credentials return `200` with `data.token`, `data.token_type`, and `data.user`.
  - Invalid credentials return `401 INVALID_CREDENTIALS`.
  - Invalid body returns `422 VALIDATION_ERROR`.

## Task 9: Implement Me Endpoint
- Goal:
  - Implement `GET /api/me` for authenticated user profile.
- Files likely affected:
  - `routes/api.php`
  - `app/Http/Controllers/MeController.php` (or equivalent)
- Definition of done:
  - Valid token returns `200` with user identity and `assigned_store_ids`.
  - Missing/invalid token returns `401 UNAUTHORIZED`.

## Task 10: Implement Stores Endpoint
- Goal:
  - Implement `GET /api/stores` with assigned stores only.
- Files likely affected:
  - `routes/api.php`
  - `app/Http/Controllers/StoreController.php` (or equivalent)
- Definition of done:
  - Response includes only stores assigned to authenticated user.
  - Output is sorted by `id` ascending.
  - Missing/invalid token returns `401 UNAUTHORIZED`.

## Task 11: Implement KPI Endpoint
- Goal:
  - Implement `GET /api/stores/{store}/kpis?date=YYYY-MM-DD`.
- Files likely affected:
  - `routes/api.php`
  - `app/Http/Controllers/StoreKpiController.php` (or equivalent)
  - query/service class for KPI lookup (optional)
- Definition of done:
  - Returns daily KPI payload matching `docs/api-spec.md`.
  - Enforces auth and store assignment.
  - Handles `404 STORE_NOT_FOUND`, `404 DATA_NOT_FOUND`, and `422 VALIDATION_ERROR`.

## Task 12: Implement Timeseries Endpoint
- Goal:
  - Implement `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD`.
- Files likely affected:
  - `routes/api.php`
  - `app/Http/Controllers/StoreTimeseriesController.php` (or equivalent)
  - query/service class for timeseries shaping (optional)
- Definition of done:
  - Accepts only `metric=footfall`.
  - Returns 24 points from `00:00` to `23:00` in ascending order.
  - Uses `null` for missing hours and returns correct summary fields.
  - Handles `404 STORE_NOT_FOUND`, `404 DATA_NOT_FOUND`, and `422 VALIDATION_ERROR`.

## Task 13: Add Validation and Error Handling
- Goal:
  - Standardize request validation and error envelope behavior across endpoints.
- Files likely affected:
  - `app/Exceptions/Handler.php` (or framework-equivalent exception renderer)
  - form request classes in `app/Http/Requests/*`
  - shared API response helper/resource classes (if used)
- Definition of done:
  - All endpoint errors use the documented envelope (`error.code`, `error.message`, `error.details`).
  - Unknown params are rejected with `422 VALIDATION_ERROR`.
  - Store-bound endpoint evaluation order matches `docs/api-spec.md`.

## Task 14: Add README Setup and cURL Examples
- Goal:
  - Document local run steps and endpoint usage for contributors.
- Files likely affected:
  - `README.md`
- Definition of done:
  - README includes minimal setup steps (install, migrate, seed, run).
  - README includes cURL examples for all five MVP endpoints.
  - README examples align with seeded demo credentials and API contract.
