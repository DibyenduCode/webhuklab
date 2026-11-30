# WebhookLab — Agent Master Instructions

## 1. Mission
Build WebhookLab, a free-for-everyone web application for outbound HTTP/webhook testing and inbound webhook capture. The primary audience is n8n automation builders and developers. Follow the specifications in `project-docs/` as the source of truth.

## 2. Mandatory reading order
Before writing or changing code, read:
1. `project-docs/01_PROJECT_OVERVIEW.md`
2. `project-docs/02_PRODUCT_REQUIREMENTS.md`
3. `project-docs/03_MVP_SCOPE.md`
4. `project-docs/04_TECH_STACK.md`
5. `project-docs/05_SYSTEM_ARCHITECTURE.md`
6. `project-docs/06_MVC_ARCHITECTURE.md`
7. `project-docs/07_DATABASE_SCHEMA.md`
8. `project-docs/08_AUTHENTICATION_AND_SECURITY.md`
9. `project-docs/09_WEBHOOK_ENGINE.md`
10. `project-docs/10_N8N_INTEGRATION.md`
11. `project-docs/11_API_SPECIFICATION.md`
12. `project-docs/12_UI_UX_GUIDELINES.md`
13. `project-docs/13_ADMIN_PANEL.md`
14. `project-docs/14_DEVELOPMENT_ROADMAP.md`
15. `project-docs/15_TESTING_AND_DEPLOYMENT.md`

If two documents appear to conflict, stop and report the conflict instead of silently choosing. Security requirements take precedence over convenience.

## 3. Non-negotiable technology constraints
- Backend: PHP 8.2+ using OOP, PDO, and a lightweight custom MVC structure.
- Database: MySQL 8.0+.
- Frontend: semantic HTML5, Tailwind CSS, and vanilla JavaScript.
- Use Fetch API/AJAX only to call WebhookLab's own backend endpoints.
- Use PHP cURL from the backend for outbound HTTP requests.
- Do not use React, Vue, Angular, Svelte, Laravel, Symfony, or a Node.js backend.
- Do not add a package manager or build pipeline unless the owner explicitly approves it. Prefer Tailwind's documented CDN approach for the initial prototype; for production, pin and self-host compiled assets if a build process is later approved.
- No paid plans, subscriptions, premium tiers, payment gateway, or feature gating.

## 4. Architecture rules
- Follow strict separation of Router, Middleware, Controller, Service, Model, and View.
- Controllers validate the request shape, call services, and return responses. Keep business logic out of controllers.
- Models contain database access only. Use PDO prepared statements.
- Services contain business rules and orchestration.
- Views contain presentation only. Escape untrusted output.
- All routes must be explicitly registered. Do not create arbitrary file-based routing.
- Keep configuration and secrets outside the public web root.
- Never commit `.env`, credentials, tokens, or production data.
- Add database migrations or versioned SQL scripts for schema changes.
- Add useful comments for non-obvious security controls.

## 5. Product rules
- Product name: WebhookLab.
- MVP includes both outbound webhook testing and inbound webhook catcher.
- Request history retention: permanent until the user deletes it or deletes their account, subject to applicable legal requirements.
- Each user can access only their own requests, captures, collections, and settings.
- Roles: `user` and `super_admin`.
- Every user receives the same product features. Technical safety limits are global fair-use controls, not paid tiers.
- Super Admin sees aggregate usage and operational metadata by default, not private payload contents or authorization secrets.

## 6. Security requirements — must never be skipped
- Treat outbound URL testing as an SSRF-sensitive feature.
- Implement URL parsing, scheme allowlisting (`http` and `https` only), hostname/IP validation, DNS resolution checks, and block loopback, private, link-local, multicast, reserved, IPv4-mapped IPv6, and cloud metadata destinations.
- Revalidate every redirect destination before following it. Prefer disabling redirects in the MVP unless safe redirect handling is implemented.
- Protect against DNS rebinding by resolving and validating at connection time where feasible; do not rely only on a one-time hostname check.
- Block unsafe ports; maintain an explicit allowlist of common HTTP/HTTPS ports configurable by the operator.
- Set connection and total timeouts, response-size limits, request-body limits, and concurrency limits.
- Do not expose internal IPs, stack traces, filesystem paths, secrets, or raw cURL diagnostics to end users.
- Inbound catcher IDs must be high-entropy, unguessable, and revocable. Apply payload size and rate limits.
- Use password hashing with `password_hash()` and verify with `password_verify()`. Rehash when needed.
- Use secure, HttpOnly, SameSite cookies; regenerate session IDs after login; enforce CSRF protection on state-changing browser requests.
- Use output escaping, prepared SQL statements, authorization checks, and rate limiting.
- Never store passwords or authorization secrets in request history in plaintext. Mask sensitive headers and redact common secret fields before persistence.
- Avoid storing full client IP addresses unless operationally essential; prefer keyed hashes or truncated/anonymized data with a documented retention policy.
- Admin actions must be permission-checked and audited.
- Do not log request bodies, tokens, cookies, or sensitive headers in application logs.

## 7. Development workflow
- Work in small, verifiable milestones from `14_DEVELOPMENT_ROADMAP.md`.
- Before each milestone, inspect the current codebase and preserve existing working functionality.
- For each feature: implement, add tests, run tests, inspect errors, update docs and `TASKS.md`.
- Do not claim a feature is complete unless the acceptance criteria and relevant tests pass.
- If a security control cannot be implemented safely, disable the affected feature and explain the blocker.
- Keep code readable and consistent. Prefer explicit code over clever abstractions.
- Add migrations and seeders for required initial data. Never hardcode a default admin password.
- Create the first super admin through a secure CLI/setup command or one-time setup process that is disabled after use.

## 8. Definition of done
A milestone is done only when:
1. Its documented behavior is implemented.
2. Authorization and validation are covered.
3. Relevant automated/manual tests pass.
4. No secrets or debug output are exposed.
5. UI states include loading, success, empty, and error states where relevant.
6. Documentation and `TASKS.md` are updated.
7. No unrelated architecture changes were introduced.

## 9. First task
Do not immediately generate the entire application. First inspect the repository, read all specifications, summarize the architecture and risks, identify ambiguities, propose a milestone checklist, and wait for the project owner to approve implementation if this is a new build session.
