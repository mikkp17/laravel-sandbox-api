# Mock Laravel Analytics API (Docs-First)

This repository defines a deliberately small mock analytics API for an LLM tool-calling student project.

Laravel project scaffolding is initialized. This phase locks the contract so implementation stays small and stable.

## What This Project Is
- A local-first Laravel API with deterministic seeded demo data.
- A narrow HTTP contract for chatbot/agent questions about single-store performance.
- A teaching/test target where responses are predictable across fresh seed runs.

## What This Project Is Not
- Not a production analytics platform clone.
- Not a general BI API with arbitrary metrics, filters, dimensions, or exports.
- Not a complex identity/authorization system.

## Local Development Goal
- One small Laravel app that runs locally with minimal setup.
- Deterministic seeds so tool-calling tests are repeatable.
- Stable JSON response shapes that do not drift between sessions.

## Final Scoped Endpoints (v1)
- `POST /api/login` (issue token)
- `GET /api/me` (current user)
- `GET /api/stores` (assigned stores only)
- `GET /api/stores/{store}/kpis?date=YYYY-MM-DD` (single-day KPIs)
- `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD` (hourly footfall for one day)

## High-Level Data Model (v1)
- `User`
- `Store`
- `DailyMetric`
- `HourlyMetric`

## Out Of Scope (v1)
- Any endpoint not listed above.
- Any entity not listed above.
- Server-side compare endpoint (can be added later; not MVP scope).
- Real-time ingestion, forecasting, exports, dashboard UI, advanced RBAC.

## Contract Source of Truth
- Product and boundaries: `docs/scope.md`
- Endpoint contract and error behavior: `docs/api-spec.md`
- Deterministic fixtures and scenarios: `docs/seed-data.md`
- Coding sequence: `docs/implementation-plan.md`
