# Mock Laravel Analytics API

This project is a small Laravel API for student exercises around store performance data.
It includes deterministic seed data so responses stay stable after reseeding.

## What You Can Do
- Authenticate and get a bearer token.
- View the current user profile.
- List stores assigned to that user.
- Fetch daily KPIs for one store and one date.
- Fetch hourly footfall timeseries for one store and one date.

## Available Endpoints
- `POST /api/login`
- `GET /api/me`
- `GET /api/stores`
- `GET /api/stores/{store}/kpis?date=YYYY-MM-DD`
- `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD`

## Project Boundaries
- Only the endpoints above are included.
- Only these entities are used: `User`, `Store`, `DailyMetric`, `HourlyMetric`.

## Reference Docs
- Scope and boundaries: `docs/scope.md`
- API contract and errors: `docs/api-spec.md`
- Deterministic demo data: `docs/seed-data.md`
- Implementation tasks: `docs/tasks.md`

## Local Setup
1. Install dependencies:
   ```bash
   composer install
   ```
2. Configure environment:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Prepare database and seed demo data:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Start the app:
   ```bash
   php artisan serve
   ```

Base URL: `http://localhost:8000`

Demo login:
- Email: `student@example.com`
- Password: `password123`

## cURL Quick Start

### 1) Login
```bash
curl -sS -X POST "http://localhost:8000/api/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"student@example.com","password":"password123"}'
```

### 2) Save token for authenticated requests
```bash
TOKEN=$(curl -sS -X POST "http://localhost:8000/api/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"student@example.com","password":"password123"}' | php -r '$json=json_decode(stream_get_contents(STDIN), true); echo $json["data"]["token"] ?? "";')
```

### 3) Current user
```bash
curl -sS "http://localhost:8000/api/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer ${TOKEN}"
```

### 4) Assigned stores
```bash
curl -sS "http://localhost:8000/api/stores" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer ${TOKEN}"
```

### 5) Daily KPIs
```bash
curl -sS "http://localhost:8000/api/stores/101/kpis?date=2026-01-15" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer ${TOKEN}"
```

### 6) Hourly footfall timeseries
```bash
curl -sS "http://localhost:8000/api/stores/103/timeseries?metric=footfall&date=2026-01-15" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer ${TOKEN}"
```
