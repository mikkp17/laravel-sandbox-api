# Product Scope (v1)

## Goal
Deliver a small mock Laravel analytics API for LLM tool-calling demos. The first version is intentionally narrow and deterministic.

## Exact In-Scope Surface

### Entities (only these 4)
- `User`
- `Store`
- `DailyMetric`
- `HourlyMetric`

### Endpoints (only these 5)
- `POST /api/login`
- `GET /api/me`
- `GET /api/stores`
- `GET /api/stores/{store}/kpis?date=YYYY-MM-DD`
- `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD`

### Auth and Access Rules
- Token-based auth using `Authorization: Bearer <token>`.
- `POST /api/login` is public.
- All other scoped endpoints require a valid token.
- A user can only access stores assigned to that user.
- Store access violations return `403` (not `200` with filtered content).

### Data and Contract Rules
- Seeded mock data is the only data source in v1.
- Seed values are deterministic across reseeds.
- JSON response shapes are stable and defined in `docs/api-spec.md`.
- `GET /api/stores` is sorted by store `id` ascending.
- Timeseries responses always return 24 hourly points (`00:00` through `23:00`) in ascending order.
- Missing hourly observations are returned as `null` values in fixed hour slots, not omitted rows.

## Supported User Questions
- "How did my store perform yesterday?"
- "Show me hourly footfall for yesterday."
- "Compare yesterday to the previous day."
  v1 behavior: comparison is done by the client/tool by calling existing endpoints for two dates.

## Non-Goals / Excluded Complexity
- No additional entities.
- No additional required endpoints.
- No server-side compare endpoint in MVP.
- No date-range endpoints.
- No multi-metric timeseries (`metric` supports only `footfall` in v1).
- No real-time ingestion pipelines.
- No exports, dashboards, forecasting, or advanced access-control models.

## Acceptance Criteria (v1)
- Route surface matches exactly the five scoped endpoints.
- Auth behavior:
  - Missing/invalid token returns `401` on protected endpoints.
  - Valid token allows access to assigned stores only.
- `POST /api/login` returns token and user payload for demo credentials.
- `GET /api/me` returns user identity plus `assigned_store_ids`.
- `GET /api/stores` returns assigned stores only, sorted by `id` ascending.
- KPI endpoint:
  - Requires valid `date=YYYY-MM-DD`.
  - Rejects unexpected query params with `422`.
  - Returns deterministic daily KPI payload for seeded records.
  - Returns `404` when no KPI record exists for that store/date.
- Timeseries endpoint:
  - Requires `metric=footfall` and valid `date=YYYY-MM-DD`.
  - Rejects unexpected query params with `422`.
  - Returns 24 ordered hourly points.
  - Uses `null` for missing hours on partial-data scenarios.
- Error payload shape is consistent across all 4xx responses (`error.code`, `error.message`, `error.details`).
