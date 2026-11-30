# 13 — Super Admin Panel

## Purpose
Provide operational visibility and basic account administration while respecting user privacy.

## Access
- Only users with `role = super_admin`.
- Enforce role checks in middleware and again at service/action boundaries where appropriate.
- Do not rely on hiding admin links in the frontend.
- Create the first Super Admin through a secure one-time CLI/setup process.
- Audit all privileged changes.

## Overview metrics
- Total registered users.
- Active and suspended users.
- New registrations by day/week/month.
- Total outbound requests.
- Total inbound captured events.
- HTTP status distribution.
- Transport error counts by category.
- Average and percentile response times where data volume permits.
- Approximate database storage usage.
- Requests per day.

## User management
Admin can:
- search users by name/email;
- view user ID, email, role, status, created date, last login;
- view aggregate request/capture counts;
- suspend or reactivate accounts;
- initiate account deletion according to policy.

Admin cannot:
- read private request or capture payloads;
- view raw Authorization/Cookie headers;
- reveal catcher tokens;
- retrieve saved credentials.

## Usage analytics
Use aggregated data and avoid expensive full-table scans. Add indexes and use date-bounded queries. Cache dashboard aggregates if necessary. Do not store raw IP addresses for analytics; use a keyed hash or anonymized source identifier only where needed for abuse prevention.

## Audit log
Record:
- admin actor ID;
- action name;
- target user ID if applicable;
- safe metadata;
- timestamp.

Never record passwords, session IDs, tokens, request bodies, or secrets in audit metadata.

## Account status behavior
Suspended users cannot log in or execute outbound requests or manage catchers. Decide and document whether existing public catcher URLs return 410/403 while owner is suspended; recommended default is disable capture and return a generic 410 response.

## Future hardening
- MFA for Super Admin.
- Admin IP allowlist where operationally feasible.
- Alerting for unusual admin actions.
- Separate break-glass account with controlled access.
