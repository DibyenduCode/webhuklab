# 08 — Authentication, Authorization, Privacy, and Security

## Authentication
- Register with name, email, and password.
- Normalize email consistently and enforce uniqueness.
- Hash passwords with `password_hash()` (prefer Argon2id when available; otherwise PASSWORD_DEFAULT).
- Verify using `password_verify()` and rehash when needed.
- Regenerate session ID after successful login and privilege changes.
- Use secure, HttpOnly, SameSite=Lax or stricter session cookies; set Secure on HTTPS.
- Apply login throttling and generic error messages to reduce account enumeration.
- Password reset tokens must be random, hashed at rest, single-use, and time-limited.
- Never create a hardcoded default super admin password. Use a one-time CLI/setup command.

## Authorization and tenant isolation
- Every user-owned query must be scoped by authenticated `user_id`.
- Do not trust a user ID supplied by browser input.
- Use role middleware for every admin route and action.
- Test IDOR cases by changing record IDs between users.
- Public catcher endpoints are token-authorized, not session-authorized.

## Browser security
- CSRF token on all state-changing browser requests.
- Escape output and use safe DOM APIs.
- Add a Content Security Policy appropriate to the chosen assets.
- Set `X-Content-Type-Options: nosniff`, `Referrer-Policy`, and suitable frame protections.
- Validate file uploads if introduced; file upload is not required for initial MVP.
- Do not render captured HTML as executable markup. Show it as escaped text.

## Outbound SSRF protection
Outbound testing is a high-risk capability. Implement a dedicated `UrlSafetyService`.
1. Accept only `http` and `https`.
2. Reject URL credentials (`user:pass@host`) unless there is a documented safe use case.
3. Reject localhost names and local/internal suffixes.
4. Resolve A and AAAA records and reject private, loopback, link-local, multicast, reserved, unspecified, and metadata addresses.
5. Handle IPv4-mapped IPv6 and unusual numeric IP formats safely.
6. Restrict ports to a configurable allowlist, initially 80 and 443 (additional ports only by operator decision).
7. Disable redirects by default. If enabled later, validate each redirect destination independently and limit redirect count.
8. Mitigate DNS rebinding by binding/validating the resolved destination at connection time where technically feasible; consider network egress firewall rules as defense in depth.
9. Do not allow access to the WebhookLab host's private network, database, control panel, or cloud metadata.
10. Never return raw internal resolver or cURL diagnostics to the user.

Important: URL checks in PHP alone may not fully defeat DNS rebinding. Production deployment should add network-level egress restrictions or isolate outbound execution in a dedicated worker/container.

## Inbound catcher protection
- Use at least 32 random bytes from a cryptographically secure generator for token creation.
- Show raw token only once; store only its hash.
- Support revoke and rotate.
- Enforce method, request body size, rate, and concurrency limits.
- Never execute payload content.
- Redact Authorization, Cookie, Set-Cookie, API key and common secret headers.
- Consider configurable header/body redaction rules.
- Apply retention as permanent until user deletion, but allow user deletion and account deletion.

## Secret handling
- Never store auth passwords or bearer tokens in history in plaintext.
- If saved-request secret persistence is later required, encrypt using an application key outside the database, with key rotation guidance.
- Mask secret fields in the UI.
- Redact sensitive query parameter names such as token, key, secret, password, signature, and auth.
- Do not log request/response payloads in server logs.

## Admin privacy
Super Admin may see:
- user ID, email, status, signup date, last active;
- aggregate request counts, method/status distribution, storage totals;
- operational error categories and timestamps.

Super Admin must not see payload bodies, raw auth headers, catcher tokens, or saved credentials by default. Any exceptional support access must be explicitly designed, audited, time-limited, and consent-based; it is not part of MVP.

## Incident response
- Provide an operator process to disable outbound testing or a compromised catcher.
- Rotate application secrets after suspected exposure.
- Review admin audit and operational logs.
- Preserve minimal evidence without copying secrets/payloads into logs.
