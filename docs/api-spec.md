# API Specification (v1)

## Contract Rules
- Base URL for local dev: `http://localhost:8000`
- Content type for requests and responses: `application/json`
- Auth scheme: `Authorization: Bearer <token>`
- Date format: `YYYY-MM-DD` (calendar date only, no time)
- Currency values: integer cents
- Timeseries granularity: hourly in store timezone (`Europe/Copenhagen` in seeded data)
- Response top-level key is always exactly one of: `data` (success) or `error` (failure).
- Unknown request parameters are rejected with `422 VALIDATION_ERROR`.

## Response Envelope

### Success Envelope
```json
{
  "data": {}
}
```

### Error Envelope
```json
{
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable message",
    "details": {}
  }
}
```

## Error Code Catalog
- `UNAUTHORIZED`: Missing or invalid bearer token.
- `INVALID_CREDENTIALS`: Login credentials do not match a user.
- `VALIDATION_ERROR`: Request fields are missing or invalid.
- `STORE_NOT_FOUND`: Store ID does not exist.
- `FORBIDDEN_STORE_ACCESS`: Authenticated user is not assigned to the store.
- `DATA_NOT_FOUND`: Store exists and is accessible, but no data row exists for requested filter.

## Store-Bound Endpoint Evaluation Order
For `GET /api/stores/{store}/kpis` and `GET /api/stores/{store}/timeseries`:
1. Require valid auth token; otherwise return `401 UNAUTHORIZED`.
2. Resolve `store` path param as an integer ID.
3. If no store exists with that ID, return `404 STORE_NOT_FOUND`.
4. If store exists but is not assigned to user, return `403 FORBIDDEN_STORE_ACCESS`.
5. Validate query params; invalid values return `422 VALIDATION_ERROR`.
6. Lookup metrics rows; missing rows return `404 DATA_NOT_FOUND`.

## Endpoint: `POST /api/login`

### Purpose
Authenticate user and issue a bearer token.

### Auth Requirement
No auth required.

### Request Parameters
Body JSON fields:
- `email` (string, required, valid email format)
- `password` (string, required, non-empty)

Example request:
```json
{
  "email": "student@example.com",
  "password": "password123"
}
```

### Validation Expectations
- Missing required fields returns `422 VALIDATION_ERROR`.
- Invalid email format returns `422 VALIDATION_ERROR`.
- Unknown body keys return `422 VALIDATION_ERROR`.
- Wrong credentials return `401 INVALID_CREDENTIALS`.

### Success Response Example (`200`)
```json
{
  "data": {
    "token": "1|w4fK1hB2s9nQxZ0r",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Demo Analyst",
      "email": "student@example.com",
      "assigned_store_ids": [101, 102, 103]
    }
  }
}
```

### Relevant Error Responses
`401 Unauthorized`:
```json
{
  "error": {
    "code": "INVALID_CREDENTIALS",
    "message": "Email or password is incorrect.",
    "details": {}
  }
}
```

`422 Unprocessable Entity`:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid request body.",
    "details": {
      "email": ["The email field is required."],
      "password": ["The password field is required."],
      "unexpected": ["The unexpected parameter is not allowed."]
    }
  }
}
```

## Endpoint: `GET /api/me`

### Purpose
Return profile for authenticated user.

### Auth Requirement
Bearer token required.

### Request Parameters
None.

### Validation Expectations
- Missing or invalid token returns `401 UNAUTHORIZED`.
- Any query parameters supplied to this endpoint return `422 VALIDATION_ERROR`.

### Success Response Example (`200`)
```json
{
  "data": {
    "id": 1,
    "name": "Demo Analyst",
    "email": "student@example.com",
    "assigned_store_ids": [101, 102, 103]
  }
}
```

### Relevant Error Responses
`401 Unauthorized`:
```json
{
  "error": {
    "code": "UNAUTHORIZED",
    "message": "Authentication token is missing or invalid.",
    "details": {}
  }
}
```

`422 Unprocessable Entity`:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid query parameters.",
    "details": {
      "unexpected": ["The unexpected parameter is not allowed."]
    }
  }
}
```

## Endpoint: `GET /api/stores`

### Purpose
List stores assigned to authenticated user.

### Auth Requirement
Bearer token required.

### Request Parameters
None.

### Validation Expectations
- Missing or invalid token returns `401 UNAUTHORIZED`.
- Response list is sorted by `id` ascending.
- Any query parameters supplied to this endpoint return `422 VALIDATION_ERROR`.

### Success Response Example (`200`)
```json
{
  "data": [
    {
      "id": 101,
      "code": "CEN-001",
      "name": "Central City",
      "city": "Copenhagen",
      "timezone": "Europe/Copenhagen"
    },
    {
      "id": 102,
      "code": "CEN-002",
      "name": "Central City Annex",
      "city": "Copenhagen",
      "timezone": "Europe/Copenhagen"
    },
    {
      "id": 103,
      "code": "RIV-001",
      "name": "Riverside Mall",
      "city": "Aarhus",
      "timezone": "Europe/Copenhagen"
    }
  ]
}
```

### Relevant Error Responses
`401 Unauthorized`:
```json
{
  "error": {
    "code": "UNAUTHORIZED",
    "message": "Authentication token is missing or invalid.",
    "details": {}
  }
}
```

`422 Unprocessable Entity`:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid query parameters.",
    "details": {
      "unexpected": ["The unexpected parameter is not allowed."]
    }
  }
}
```

## Endpoint: `GET /api/stores/{store}/kpis?date=YYYY-MM-DD`

### Purpose
Return one store's daily KPIs for one date.

### Auth Requirement
Bearer token required and user must be assigned to `{store}`.

### Request Parameters
Path params:
- `store` (integer, required, positive)

Query params:
- `date` (string, required, format `YYYY-MM-DD`, must be calendar-valid)

Example request:
`GET /api/stores/101/kpis?date=2026-01-15`

### Validation Expectations
- Missing `date` returns `422 VALIDATION_ERROR`.
- Invalid `date` format/value returns `422 VALIDATION_ERROR`.
- Unknown query params return `422 VALIDATION_ERROR`.
- If store ID does not exist, return `404 STORE_NOT_FOUND`.
- If store exists but is unassigned, return `403 FORBIDDEN_STORE_ACCESS`.
- If daily metric row is missing for store/date, return `404 DATA_NOT_FOUND`.

### Success Response Example (`200`)
```json
{
  "data": {
    "store": {
      "id": 101,
      "code": "CEN-001",
      "name": "Central City",
      "timezone": "Europe/Copenhagen"
    },
    "date": "2026-01-15",
    "kpis": {
      "footfall": 770,
      "transactions": 193,
      "revenue_cents": 4598400,
      "conversion_rate": 0.2506,
      "avg_basket_value_cents": 23826,
      "data_status": "complete"
    }
  }
}
```

### KPI Field Rules
- `footfall`: integer `>= 0`
- `transactions`: integer `>= 0`
- `revenue_cents`: integer `>= 0`
- `conversion_rate`: number rounded to 4 decimals
- `avg_basket_value_cents`: integer `>= 0`
- `data_status`: enum `complete | partial`

### Relevant Error Responses
`401 Unauthorized`:
```json
{
  "error": {
    "code": "UNAUTHORIZED",
    "message": "Authentication token is missing or invalid.",
    "details": {}
  }
}
```

`403 Forbidden`:
```json
{
  "error": {
    "code": "FORBIDDEN_STORE_ACCESS",
    "message": "You are not allowed to access this store.",
    "details": {
      "store_id": 104
    }
  }
}
```

`404 Not Found` (store missing):
```json
{
  "error": {
    "code": "STORE_NOT_FOUND",
    "message": "Store not found.",
    "details": {
      "store_id": 999
    }
  }
}
```

`404 Not Found` (data missing):
```json
{
  "error": {
    "code": "DATA_NOT_FOUND",
    "message": "No KPI data found for the requested store and date.",
    "details": {
      "store_id": 101,
      "date": "2026-02-01"
    }
  }
}
```

`422 Unprocessable Entity`:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid query parameters.",
    "details": {
      "date": ["The date must match format YYYY-MM-DD."]
    }
  }
}
```

## Endpoint: `GET /api/stores/{store}/timeseries?metric=footfall&date=YYYY-MM-DD`

### Purpose
Return hourly values for one metric for one store on one date.

### Auth Requirement
Bearer token required and user must be assigned to `{store}`.

### Request Parameters
Path params:
- `store` (integer, required, positive)

Query params:
- `metric` (string, required, must equal `footfall`, lowercase)
- `date` (string, required, format `YYYY-MM-DD`, must be calendar-valid)

Example request:
`GET /api/stores/101/timeseries?metric=footfall&date=2026-01-15`

### Validation Expectations
- Missing/invalid `metric` returns `422 VALIDATION_ERROR`.
- Missing/invalid `date` returns `422 VALIDATION_ERROR`.
- Unknown query params return `422 VALIDATION_ERROR`.
- If store ID does not exist, return `404 STORE_NOT_FOUND`.
- If store exists but is unassigned, return `403 FORBIDDEN_STORE_ACCESS`.
- If no hourly series exists for store/metric/date, return `404 DATA_NOT_FOUND`.
- Success payload always includes 24 points from `00:00` to `23:00` in ascending order.
- Missing hourly values must be represented as `null` values in `points`.

### Success Response Example (`200`)
```json
{
  "data": {
    "store": {
      "id": 101,
      "code": "CEN-001",
      "name": "Central City",
      "timezone": "Europe/Copenhagen"
    },
    "metric": "footfall",
    "date": "2026-01-15",
    "granularity": "hour",
    "unit": "count",
    "points": [
      { "hour": "00:00", "value": 3 },
      { "hour": "01:00", "value": 2 },
      { "hour": "02:00", "value": 1 },
      { "hour": "03:00", "value": 1 },
      { "hour": "04:00", "value": 2 },
      { "hour": "05:00", "value": 4 },
      { "hour": "06:00", "value": 8 },
      { "hour": "07:00", "value": 15 },
      { "hour": "08:00", "value": 29 },
      { "hour": "09:00", "value": 43 },
      { "hour": "10:00", "value": 52 },
      { "hour": "11:00", "value": 58 },
      { "hour": "12:00", "value": 64 },
      { "hour": "13:00", "value": 61 },
      { "hour": "14:00", "value": 57 },
      { "hour": "15:00", "value": 55 },
      { "hour": "16:00", "value": 62 },
      { "hour": "17:00", "value": 71 },
      { "hour": "18:00", "value": 66 },
      { "hour": "19:00", "value": 49 },
      { "hour": "20:00", "value": 31 },
      { "hour": "21:00", "value": 19 },
      { "hour": "22:00", "value": 11 },
      { "hour": "23:00", "value": 6 }
    ],
    "summary": {
      "total": 770,
      "missing_hours": 0
    }
  }
}
```

### Timeseries Field Rules
- `points[*].hour`: string fixed to hour labels `00:00`..`23:00`
- `points[*].value`: integer `>= 0` or `null`
- `summary.total`: integer sum of non-null point values
- `summary.missing_hours`: integer count of `null` point values

### Relevant Error Responses
`401 Unauthorized`:
```json
{
  "error": {
    "code": "UNAUTHORIZED",
    "message": "Authentication token is missing or invalid.",
    "details": {}
  }
}
```

`403 Forbidden`:
```json
{
  "error": {
    "code": "FORBIDDEN_STORE_ACCESS",
    "message": "You are not allowed to access this store.",
    "details": {
      "store_id": 104
    }
  }
}
```

`404 Not Found` (store missing):
```json
{
  "error": {
    "code": "STORE_NOT_FOUND",
    "message": "Store not found.",
    "details": {
      "store_id": 999
    }
  }
}
```

`404 Not Found` (data missing):
```json
{
  "error": {
    "code": "DATA_NOT_FOUND",
    "message": "No timeseries data found for the requested store, metric, and date.",
    "details": {
      "store_id": 101,
      "metric": "footfall",
      "date": "2026-02-01"
    }
  }
}
```

`422 Unprocessable Entity`:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid query parameters.",
    "details": {
      "metric": ["The selected metric is invalid. Allowed: footfall."],
      "date": ["The date must match format YYYY-MM-DD."]
    }
  }
}
```
