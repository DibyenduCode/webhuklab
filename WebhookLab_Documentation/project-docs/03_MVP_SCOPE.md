# 03 — MVP Scope and Boundaries

## Included in MVP
1. Sign up, login, logout, password reset, profile.
2. User dashboard with recent activity and usage summary.
3. Outbound HTTP request builder.
4. Methods: GET, POST, PUT, PATCH, DELETE; HEAD/OPTIONS may be enabled if verified.
5. Query parameters and custom headers.
6. JSON, raw text, and URL-encoded body support. Multipart form data is included only if safely implemented.
7. PHP cURL outbound engine with SSRF protections.
8. Response inspector: status, headers, body, latency, size, Pretty/Raw/JSON tree.
9. JSON syntax validation.
10. Permanent request history with user-controlled deletion.
11. Saved request collections and replay.
12. Inbound webhook catcher: create endpoint, receive request, respond, inspect event, revoke URL.
13. n8n Test URL and Production URL testing guidance.
14. Super Admin account management and aggregate monitoring.
15. Audit logging, rate limiting, security and deployment documentation.

## Deferred
- Team collaboration and shared workspaces.
- Environment variables and secrets vault.
- Import/export Postman collections.
- Automated test assertions and chained requests.
- Scheduled monitors and uptime checks.
- WebSocket, GraphQL, gRPC, SOAP-specific tooling.
- File/binary upload and large streaming responses.
- Retry queues and guaranteed webhook delivery.
- Publicly shareable request collections.
- AI assistant or AI debugging.
- Native mobile application.

## Technical limits
Limits must be configurable globally and apply equally to all users. They are platform protection controls, not monetized tiers. Initial suggested defaults (validate against hosting capacity):
- Outbound request body: 1 MiB.
- Inbound capture body: 1 MiB.
- Captured response body: 2 MiB.
- Outbound total timeout: 20 seconds.
- Connection timeout: 5 seconds.
- Redirects: disabled by default.
- Concurrent outbound calls per user: 3.
- Inbound rate: configurable per catcher and source; begin conservatively.
- History: permanent by default, user-deletable.
- Pagination: 25 records per page.

Do not present these values as guaranteed service-level commitments. Make them configuration values and document operator tuning.

## MVP release gates
- Authentication and tenant isolation tests pass.
- SSRF test suite passes.
- Outbound request and inbound catcher flows pass.
- Payload and timeout limits are enforced.
- History is persisted and deletable.
- Admin cannot access private payloads through normal UI/API.
- Backup and restore procedure is tested.
- Production secrets are not in source control.
