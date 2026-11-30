# 15 — Testing and Deployment

## Testing strategy

### Unit tests
- URL parser and URL safety policy.
- IP classification and hostname resolution rules.
- Request validation.
- Header and query redaction.
- JSON validation.
- Response normalization.
- Token generation/hash verification.
- Usage aggregation.

### Integration tests
- PDO models and migrations.
- Registration/login/logout.
- CSRF validation.
- Owner-scoped history access.
- Outbound cURL against controlled test endpoints.
- Inbound catcher capture and response.
- Admin role enforcement and audit log.
- Account deletion cascade/anonymization.

### Security tests
- SSRF attempts against localhost, RFC1918, link-local, IPv6 local, metadata addresses, unusual IP forms.
- Redirect to blocked IP.
- DNS rebinding simulation where test infrastructure permits.
- Unsupported scheme (`file:`, `ftp:`, `gopher:`).
- Unsafe ports.
- Header injection and CRLF.
- Oversized request and response.
- Rate-limit bypass attempts.
- IDOR by swapping record IDs.
- CSRF on every state-changing route.
- XSS through captured headers/body and response content.
- SQL injection payloads.
- Session fixation and privilege escalation.
- Secret leakage in database, UI, logs, and error responses.

### Manual acceptance scenarios
1. Register a new account and log in.
2. Send GET to a controlled public test endpoint.
3. Send POST JSON to a controlled endpoint and inspect response.
4. Send a request that returns HTTP 404 and verify it is recorded as an HTTP response.
5. Send a request to a non-resolving hostname and verify a safe DNS error.
6. Create a catcher URL and send JSON from an external HTTP client.
7. Confirm the captured event appears in the owning account.
8. Log in as a different user and verify the event is inaccessible.
9. Rotate catcher token and verify old URL no longer works.
10. Delete a history item and confirm it disappears.
11. Use n8n Test URL while workflow is listening.
12. Use n8n Production URL while workflow is active.
13. Verify admin sees aggregate usage but not payloads.
14. Suspend a user and verify access is blocked.

## Production deployment
- Use a supported Linux distribution and maintained PHP 8.2+ runtime.
- Configure Apache/LiteSpeed document root to `public/`, never project root.
- Enable HTTPS and redirect HTTP to HTTPS.
- Use MySQL 8+ with a dedicated least-privilege database user.
- Keep `.env`, logs, and non-public storage outside document root.
- Set production error display off; log sanitized errors to protected storage.
- Set PHP upload/post/body limits to align with application limits.
- Configure cron only for necessary cleanup/maintenance tasks; permanent user history must not be auto-deleted.
- Configure database backups and test restore.
- Configure network egress firewall to block private/internal/metadata ranges from outbound execution.
- Ensure catcher route is reachable publicly if inbound webhooks are required.
- Monitor CPU, memory, disk, database size, request volume, and error rate.

## Environment variables (example names)
- `APP_ENV`
- `APP_DEBUG`
- `APP_URL`
- `APP_KEY`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `SESSION_SECURE_COOKIE`
- `OUTBOUND_CONNECT_TIMEOUT`
- `OUTBOUND_TOTAL_TIMEOUT`
- `OUTBOUND_MAX_REQUEST_BYTES`
- `OUTBOUND_MAX_RESPONSE_BYTES`
- `CATCHER_MAX_BODY_BYTES`
- `RATE_LIMIT_WINDOW_SECONDS`
- `RATE_LIMIT_MAX_REQUESTS`

Provide `.env.example` with placeholders only. Generate `APP_KEY` securely during installation.

## Backups and retention
- Back up database and required application configuration securely.
- Encrypt backups at rest and restrict access.
- Test restoration periodically.
- User history remains permanent unless user deletes it or deletes their account.
- Document backup rotation: deleted records may remain in encrypted backups until backup expiry.

## Release checklist
- [ ] HTTPS works and HTTP redirects to HTTPS.
- [ ] Public root points to `/public`.
- [ ] `.env` is not web-accessible.
- [ ] Production debug mode is disabled.
- [ ] Super Admin bootstrap is disabled after setup.
- [ ] SSRF tests pass and egress firewall is active.
- [ ] Cross-user isolation tests pass.
- [ ] Request and response size limits are enforced.
- [ ] Rate limits are enabled.
- [ ] Backups and restore tested.
- [ ] Admin audit logging enabled.
- [ ] No secrets appear in source control, UI, database history, or logs.
- [ ] Privacy notice explains permanent history and deletion behavior.
