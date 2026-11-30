# 11 — Internal API Specification

All browser API routes are same-origin and require authenticated sessions unless explicitly marked public. Use JSON request/response envelopes. All state-changing browser requests require CSRF protection.

## Response envelope
Success:
```json
{
  "success": true,
  "data": {},
  "message": "Completed"
}
```
Failure:
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Please check the submitted values"
  }
}
```

## Authentication
- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `POST /api/auth/forgot-password`
- `POST /api/auth/reset-password`
- `GET /api/me`
- `PATCH /api/me`

## Outbound requests
- `POST /api/requests/execute`
- `GET /api/history`
- `GET /api/history/{id}`
- `DELETE /api/history/{id}`
- `POST /api/history/{id}/replay`
- `DELETE /api/history` (selected IDs or explicit clear-all confirmation)

Example execute request:
```json
{
  "method": "POST",
  "url": "https://example.com/webhook",
  "query": [{"key": "source", "value": "webhooklab"}],
  "headers": [{"key": "Content-Type", "value": "application/json"}],
  "body_type": "json",
  "body": "{\"event\":\"test\",\"order_id\":123}",
  "auth": {"type": "none"}
}
```

The backend must validate URL, method, header names/values, payload size, and auth shape. Never trust client-provided user ID.

## Saved requests and collections
- `GET /api/saved-requests`
- `POST /api/saved-requests`
- `GET /api/saved-requests/{id}`
- `PATCH /api/saved-requests/{id}`
- `DELETE /api/saved-requests/{id}`
- `GET /api/collections`
- `POST /api/collections`
- `PATCH /api/collections/{id}`
- `DELETE /api/collections/{id}`
- `POST /api/collections/{id}/requests`

## Catcher management
- `GET /api/catchers`
- `POST /api/catchers`
- `GET /api/catchers/{id}`
- `PATCH /api/catchers/{id}`
- `POST /api/catchers/{id}/rotate`
- `POST /api/catchers/{id}/disable`
- `DELETE /api/catchers/{id}`
- `GET /api/catchers/{id}/events`
- `GET /api/catchers/{id}/events/{eventId}`
- `DELETE /api/catchers/{id}/events/{eventId}`

Public inbound route:
- `ANY /catch/{token}` — no browser session required; token lookup, method/body/rate validation mandatory. Do not expose management operations through this route.

## Admin
- `GET /api/admin/overview`
- `GET /api/admin/users`
- `GET /api/admin/users/{id}`
- `PATCH /api/admin/users/{id}/status`
- `GET /api/admin/usage`
- `GET /api/admin/audit-logs`

Every admin endpoint requires `super_admin` role middleware and audit logging for mutations.

## HTTP status conventions
- 200: successful read/action.
- 201: resource created.
- 204: successful delete with no body, if used consistently.
- 400: malformed request.
- 401: unauthenticated.
- 403: unauthorized/CSRF failure.
- 404: resource not found or not owned.
- 409: conflict.
- 422: validation error.
- 429: rate limited.
- 500: generic internal error.

## Pagination
Use `page` and `per_page`, with a hard maximum `per_page` (e.g. 100). Return `items`, `page`, `per_page`, and `total`. Scope every query by owner.
