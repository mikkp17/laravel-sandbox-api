# Seed Data Design (v1)

## Purpose
Provide deterministic local fixtures so agent/tool tests are repeatable after every fresh seed.

## Seed Invariants
- IDs are fixed (no auto-randomized IDs in fixtures).
- Demo user credentials are fixed.
- Daily metric rows listed below are required.
- Hourly timeseries fixture rows listed below are required.

## Demo User
- `id`: `1`
- `name`: `Demo Analyst`
- `email`: `student@example.com`
- `password`: `password123`
- Assigned stores: `101`, `102`, `103`
- Unassigned store for access-control tests: `104`

## Demo Stores (4)

| id  | code    | name               | city       | timezone          | assigned_to_demo_user |
|-----|---------|--------------------|------------|-------------------|-----------------------|
| 101 | CEN-001 | Central City       | Copenhagen | Europe/Copenhagen | yes                   |
| 102 | CEN-002 | Central City Annex | Copenhagen | Europe/Copenhagen | yes                   |
| 103 | RIV-001 | Riverside Mall     | Aarhus     | Europe/Copenhagen | yes                   |
| 104 | AIR-001 | Airport Kiosk      | Copenhagen | Europe/Copenhagen | no                    |

## Required DailyMetric Rows

These rows are the source of truth for `GET /api/stores/{store}/kpis` examples.

| store_id | date       | footfall | transactions | revenue_cents | conversion_rate | avg_basket_value_cents | data_status |
|----------|------------|----------|--------------|---------------|-----------------|------------------------|-------------|
| 101      | 2026-01-14 | 812      | 204          | 4865400       | 0.2512          | 23850                  | complete    |
| 101      | 2026-01-15 | 770      | 193          | 4598400       | 0.2506          | 23826                  | complete    |
| 102      | 2026-01-14 | 730      | 178          | 3900000       | 0.2438          | 21910                  | complete    |
| 102      | 2026-01-15 | 740      | 130          | 2860000       | 0.1757          | 22000                  | complete    |
| 103      | 2026-01-14 | 690      | 152          | 3556800       | 0.2203          | 23400                  | complete    |
| 103      | 2026-01-15 | 640      | 128          | 3097600       | 0.2000          | 24200                  | partial     |

## Required HourlyMetric Fixtures

Only `metric=footfall` is in scope for v1 timeseries.

### Store 101, 2026-01-15 (Normal Day, complete)
Values for hours `00:00`..`23:00`:
`[3,2,1,1,2,4,8,15,29,43,52,58,64,61,57,55,62,71,66,49,31,19,11,6]`

### Store 102, 2026-01-15 (Weaker conversion day, complete)
Values for hours `00:00`..`23:00`:
`[2,1,1,1,2,3,7,15,27,43,52,58,63,59,55,52,58,68,63,47,30,18,10,5]`

### Store 103, 2026-01-15 (Partial day with missing data)
Values for hours `00:00`..`23:00` where `null` means missing observation:
`[2,1,1,null,null,null,7,14,26,40,47,53,58,null,52,50,56,65,60,45,29,18,10,6]`

Missing-hour slots for this scenario: `03:00`, `04:00`, `05:00`, `13:00`.

### Coverage note for 2026-01-14 hourly data
- Not required for MVP contract.
- If omitted, `/timeseries` for `date=2026-01-14` should return `404 DATA_NOT_FOUND`.

## Deterministic Scenario Mapping
- Normal day: store `101`, date `2026-01-15`.
- Weaker conversion day: store `102`, date `2026-01-15`.
- Partial/missing data day: store `103`, date `2026-01-15`.
- Ambiguous naming scenario: stores `101` (Central City) and `102` (Central City Annex).

## Example Credentials and Test Intent

Login request:
```json
{
  "email": "student@example.com",
  "password": "password123"
}
```

Recommended baseline test calls:
- `GET /api/me`
- `GET /api/stores`
- `GET /api/stores/101/kpis?date=2026-01-15`
- `GET /api/stores/102/kpis?date=2026-01-15`
- `GET /api/stores/103/timeseries?metric=footfall&date=2026-01-15`
- `GET /api/stores/104/kpis?date=2026-01-15` should return `403 FORBIDDEN_STORE_ACCESS`
