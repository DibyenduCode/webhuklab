# 09 — Outbound Webhook / HTTP Engine

## Purpose
Execute a user-configured HTTP request from the WebhookLab backend and return a normalized response for inspection.

## Request input model
- method
- URL
- query parameters
- headers
- body type
- body content
- authentication mode
- optional saved request ID

Validate all fields server-side. Enforce maximum counts and lengths for headers and parameters.

## Supported methods
GET, POST, PUT, PATCH, DELETE are primary MVP methods. HEAD and OPTIONS may be enabled after testing. Reject CONNECT, TRACE, and arbitrary custom methods.

## Body types
- `none`
- `json`
- `raw`
- `x-www-form-urlencoded`
- `multipart/form-data` (only if implemented with safe field limits)

For JSON, validate syntax before sending but allow the user to explicitly send invalid raw text using Raw mode. Do not silently alter the user's payload.

## PHP cURL behavior
- Use cURL with explicit options.
- Set connect timeout and total timeout.
- Set maximum response bytes by aborting once the configured limit is exceeded.
- Capture status and headers safely.
- Do not automatically follow redirects in MVP.
- Do not forward browser cookies.
- Do not forward WebhookLab internal headers.
- Set a neutral User-Agent such as `WebhookLab/1.0`.
- Preserve response body as text; parse JSON only as an additional view.
- Record elapsed time using a monotonic/high-resolution timer.
- Handle TLS verification; never disable certificate verification in production.

## Response normalization
Return:
- `http_status` (nullable when no HTTP response)
- `status_text` if available
- `response_headers` (redacted where necessary)
- `response_body`
- `content_type`
- `response_size_bytes`
- `duration_ms`
- `json_valid`
- `json_error` (nullable)
- `transport_error_code` (nullable)
- `transport_error_message_safe` (nullable)

A 4xx/5xx target response is a valid HTTP response, not a transport failure.

## Error categories
- `INVALID_URL`
- `BLOCKED_DESTINATION`
- `UNSUPPORTED_PORT`
- `DNS_ERROR`
- `TLS_ERROR`
- `CONNECTION_REFUSED`
- `CONNECTION_TIMEOUT`
- `REQUEST_TIMEOUT`
- `RESPONSE_TOO_LARGE`
- `INVALID_REQUEST`
- `INTERNAL_ERROR`

## Persistence
Persist a redacted request representation and the response, with user ID and timestamp. Never persist authorization secrets. If the body contains likely secret values, apply configurable redaction before persistence. Explain that payloads may contain personal data and users should avoid sending secrets.

## Replay behavior
Replay uses the saved request definition, but sensitive credentials must be re-entered unless an approved encrypted-secret vault is implemented. Show a confirmation before sending a replay.

## UI behavior
- Show sending state and disable duplicate submission.
- Display target HTTP status even for 4xx/5xx.
- Display transport failures separately.
- Offer Pretty, Raw, and JSON tree views.
- Keep response content escaped; never execute HTML or scripts returned by target.
