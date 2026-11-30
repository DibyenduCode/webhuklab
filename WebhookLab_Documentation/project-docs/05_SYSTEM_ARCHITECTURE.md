# 05 — System Architecture

## High-level architecture

```text
Browser
  |
  | HTTPS / Fetch (same-origin)
  v
Public Web Root
  |
  v
PHP Front Controller / Router
  |
  +--> Middleware: session, CSRF, role, rate limit
  |
  v
Controllers
  |
  v
Services
  |                  \
  |                   \--> PHP cURL --> External HTTP endpoint / n8n
  |
  +--> Models --> PDO --> MySQL
  |
  +--> Inbound Catcher Service (public catcher route)
                         |
                         +--> Validate token and limits
                         +--> Persist capture
                         +--> Return configured safe response
```

## Main subsystems
1. **Web application:** authentication, dashboard, request builder, history, collections, settings.
2. **Outbound engine:** validates target, prepares request, performs cURL call, normalizes response, stores history.
3. **Inbound catcher:** maps a high-entropy route token to a user's catcher, validates size/rate, stores event, returns configured response.
4. **Administration:** user management, aggregate metrics, audit log.
5. **Persistence:** users, saved requests, history, catcher endpoints, captures, collections, usage and audit metadata.

## Request lifecycle — outbound
1. Browser submits request configuration to authenticated backend route.
2. Middleware verifies session, CSRF, and rate limits.
3. Controller validates request shape.
4. Service validates URL and target destination against SSRF policy.
5. HTTP client executes cURL with strict timeouts, body caps, safe headers, and redirects disabled by default.
6. Service normalizes status, headers, body, elapsed time, and error category.
7. Service redacts secrets and persists history.
8. Controller returns a JSON envelope to browser.
9. UI renders response in Pretty, Raw, or structured view.

## Request lifecycle — inbound
1. External sender calls `/catch/{unguessable-token}`.
2. Router resolves the catcher token without requiring a logged-in browser session.
3. Catcher service checks token status, method policy, body size, and rate limits.
4. Service captures request metadata and redacted headers/body according to privacy settings.
5. Service returns the configured safe HTTP response.
6. Owner sees the event in their authenticated dashboard.

## Failure handling
- Distinguish target HTTP error responses (e.g. 404/500) from transport failures (timeout, DNS, TLS, refused connection).
- A target returning HTTP 500 is still a completed HTTP exchange; record its status and response.
- A cURL timeout or DNS failure has no target HTTP status; record a normalized error category.
- Do not leak internal exception text or network diagnostics to the browser.
- Keep operational logs separate from user-visible request history.

## Deployment topology
Initial MVP can run as a single PHP/MySQL application on a Linux VPS. Keep the HTTP engine and catcher logic behind service interfaces so they can later be moved to a separate worker/service. Do not introduce queues or microservices before needed.

## Scaling path
- Add queue/worker for long-running capture processing if required.
- Move large payload storage to private object storage only after a deliberate architecture decision.
- Add database partitioning or archival only if measured volume requires it.
- Add a separate egress worker with network-level restrictions for stronger SSRF containment.
