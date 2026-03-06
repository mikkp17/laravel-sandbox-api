# Implementation Plan (Small Coding Slices)

This plan keeps implementation incremental and aligned to the locked MVP contract.

## Global Constraints (apply to every slice)
- Do not add endpoints beyond the 5 scoped routes.
- Do not add entities beyond `User`, `Store`, `DailyMetric`, `HourlyMetric`.
- Keep JSON payloads exactly aligned with `docs/api-spec.md`.
- Keep fixtures deterministic and aligned with `docs/seed-data.md`.

## Slice 1: Laravel Skeleton + Token Auth
- Tasks:
  - Initialize Laravel API project structure.
  - Install and configure Laravel Sanctum for bearer tokens.
  - Configure API auth middleware for protected routes.
- Done when:
  - App boots locally.
  - Token-protected test route returns `401` when no token is supplied.

## Slice 2: Models + Migrations
- Tasks:
  - Create/confirm models: `User`, `Store`, `DailyMetric`, `HourlyMetric`.
  - Add migrations for those models.
  - Add a simple user-store assignment relation.
- Done when:
  - Migrations run successfully on a fresh database.
  - Relationships support assigned-store filtering and metric lookup.

## Slice 3: Seed Data
- Tasks:
  - Seed demo user and four stores with fixed IDs.
  - Seed required `DailyMetric` rows from `docs/seed-data.md`.
  - Seed required `HourlyMetric` rows from `docs/seed-data.md`.
- Done when:
  - Reseeding reproduces identical values.
  - Scenario coverage is present: normal, weaker conversion, partial data, ambiguous naming.

## Slice 4: Auth Endpoints
- Tasks:
  - Implement `POST /api/login`.
  - Implement `GET /api/me`.
  - Return response and error envelopes exactly as specified.
- Done when:
  - Valid credentials return token and user payload.
  - Invalid credentials return `401 INVALID_CREDENTIALS`.
  - Body validation failures (including unexpected body keys) return `422 VALIDATION_ERROR`.

## Slice 5: Stores Endpoint
- Tasks:
  - Implement `GET /api/stores`.
  - Return only assigned stores.
  - Sort output by store `id` ascending.
- Done when:
  - Demo user sees stores `101`, `102`, `103` only.
  - Response shape matches `docs/api-spec.md`.
  - Unexpected query params return `422 VALIDATION_ERROR`.

## Slice 6: KPI Endpoint
- Tasks:
  - Implement `GET /api/stores/{store}/kpis?date=YYYY-MM-DD`.
  - Enforce store resolution/access rules and query validation.
  - Return KPI fields exactly as defined.
- Done when:
  - Success responses match seeded rows.
  - Error cases match contract: `401`, `403`, `404 STORE_NOT_FOUND`, `404 DATA_NOT_FOUND`, `422`.
  - Unexpected query params return `422 VALIDATION_ERROR`.

## Slice 7: Timeseries Endpoint
- Tasks:
  - Implement `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD`.
  - Enforce `metric=footfall` only.
  - Return 24 ordered points and preserve `null` for missing hours.
- Done when:
  - Success payload includes `summary.total` and `summary.missing_hours` with correct values.
  - Error cases match contract: `401`, `403`, `404 STORE_NOT_FOUND`, `404 DATA_NOT_FOUND`, `422`.
  - Unexpected query params return `422 VALIDATION_ERROR`.

## Slice 8: README Polish + cURL Checks
- Tasks:
  - Add quickstart commands once implementation exists.
  - Add cURL examples for the five endpoints.
  - Verify docs and implementation remain synchronized.
- Done when:
  - A new contributor can run, authenticate, and call all scoped endpoints using docs only.

## Minimal Verification Checklist
- Route list includes exactly 5 endpoints.
- No extra models/resources were introduced.
- Seed values match documented fixtures.
- Response envelopes are consistent for all endpoints.
- Access control blocks unassigned store access with `403`.
