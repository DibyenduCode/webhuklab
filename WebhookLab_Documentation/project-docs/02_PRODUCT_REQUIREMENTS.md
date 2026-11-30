# 02 — Product Requirements

## 1. Functional requirements

### Authentication and account
- FR-AUTH-01: A visitor can register with name, email, and password.
- FR-AUTH-02: A registered user can log in and log out.
- FR-AUTH-03: A user can request a password reset using a time-limited, single-use token.
- FR-AUTH-04: A user can update basic profile details and password.
- FR-AUTH-05: A user can delete their account; deletion removes or schedules removal of owned data according to the deletion policy.
- FR-AUTH-06: The application supports `user` and `super_admin` roles.

### Outbound tester
- FR-OUT-01: A user can enter an HTTP/HTTPS URL.
- FR-OUT-02: Supported methods are GET, POST, PUT, PATCH, DELETE, HEAD, and OPTIONS. The first five are prominent in the UI.
- FR-OUT-03: A user can configure query parameters and headers.
- FR-OUT-04: A user can send JSON, raw text, URL-encoded, or multipart form data. Binary upload can be deferred if not safely implemented.
- FR-OUT-05: Authentication presets include None, Bearer Token, and Basic Auth. Credentials must be masked and redacted in history.
- FR-OUT-06: The system returns HTTP status, response headers, response body, response size, and elapsed time.
- FR-OUT-07: The user can switch between Pretty, Raw, and structured JSON views.
- FR-OUT-08: Invalid JSON is shown as raw text with a clear validation error; it must not be discarded.
- FR-OUT-09: A user can repeat a request from history.
- FR-OUT-10: The system handles timeout, DNS, TLS, connection, and response-size errors gracefully.

### Inbound catcher
- FR-IN-01: A user can create, name, enable, disable, and delete a catcher endpoint.
- FR-IN-02: Each catcher receives a cryptographically random, unguessable public path token.
- FR-IN-03: The catcher accepts configured HTTP methods and captures method, path metadata, query parameters, safe headers, body, content type, received timestamp, and source metadata subject to privacy rules.
- FR-IN-04: The catcher returns a configurable simple HTTP response, with a safe default of `200 OK`.
- FR-IN-05: The user can view, search, and delete captured events.
- FR-IN-06: The user can copy the catcher URL and send a test event.
- FR-IN-07: The user can revoke/rotate a catcher URL.
- FR-IN-08: The system applies rate and payload limits and does not execute captured content.

### History and collections
- FR-HIS-01: Outbound request history is stored permanently until user deletion or account deletion.
- FR-HIS-02: Inbound capture history is stored permanently until user deletion or account deletion.
- FR-HIS-03: A user can filter history by direction, method, status, date, and keyword.
- FR-HIS-04: A user can delete individual records or clear selected history.
- FR-HIS-05: A user can save reusable request definitions in collections.
- FR-HIS-06: Saved requests can be duplicated and replayed.

### Administration
- FR-ADM-01: Super Admin can view users, account status, registration date, last active time, and aggregate usage.
- FR-ADM-02: Super Admin can suspend/reactivate accounts.
- FR-ADM-03: Super Admin can view platform-wide counts, success/failure ratios, request volume, and storage usage.
- FR-ADM-04: Admin actions are recorded in an audit log.
- FR-ADM-05: Admin does not see private payload bodies or secrets by default.
- FR-ADM-06: Admin access is protected by role middleware and preferably additional MFA in a later hardening milestone.

## 2. Non-functional requirements
- NFR-01: PHP 8.2+, MySQL 8.0+, HTML5, Tailwind CSS, vanilla JavaScript.
- NFR-02: Strict MVC with OOP and PDO.
- NFR-03: All user-owned data is tenant-isolated by `user_id`.
- NFR-04: All user-facing pages are responsive and keyboard accessible.
- NFR-05: The application provides understandable error messages without exposing internals.
- NFR-06: Use pagination for histories and user lists.
- NFR-07: Use configurable global fair-use limits, equal for all users.
- NFR-08: Store timestamps in UTC and render in the user's selected/browser timezone.
- NFR-09: Use database indexes for common user/date/status filters.
- NFR-10: Log operational metadata without secrets or payload content.

## 3. User stories
- As a developer, I want to send a POST JSON request to an n8n webhook so I can test my workflow.
- As a developer, I want to see status, response time, headers, and body so I can debug failures.
- As a developer, I want to replay a prior request so I can reproduce a bug.
- As an automation builder, I want a temporary catcher URL so I can inspect what an external service sends.
- As a user, I want my request history to remain available until I delete it.
- As an administrator, I want aggregate usage metrics without exposing user secrets.

## 4. Acceptance principles
Every requirement must have a corresponding test or explicit manual verification step. A UI control must perform its stated action; do not ship decorative/inert controls.
