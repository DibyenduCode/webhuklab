# 14 — Development Roadmap

Build in small milestones. Do not generate all modules in one pass.

## Milestone 0 — Repository and specification review
- Read all documentation.
- Inspect existing files.
- Confirm PHP/server version and database availability.
- Produce implementation checklist and identify unresolved decisions.
- No feature coding until owner approves the plan.

## Milestone 1 — Project foundation
- Create directory structure and autoloading.
- Implement front controller and explicit router.
- Implement configuration loader and environment handling.
- Implement PDO database service.
- Add error handling and logging.
- Add initial migration runner.
**Exit:** app boots and database connection is verified without exposing secrets.

## Milestone 2 — Authentication and authorization
- Registration, login, logout.
- Session hardening and CSRF.
- Password reset flow.
- Role middleware.
- Secure super admin setup command.
**Exit:** auth tests, role tests, session tests, and cross-user isolation tests pass.

## Milestone 3 — UI shell and dashboard
- Responsive layout and navigation.
- Dashboard cards and recent activity placeholders connected to real endpoints.
- Profile/settings.
**Exit:** no inert controls; empty/loading/error states work.

## Milestone 4 — Outbound engine
- URL safety service and SSRF tests first.
- Request validation.
- cURL execution.
- Response normalization.
- JSON validation and response limits.
**Exit:** safe requests work; blocked destinations are rejected; transport errors are handled.

## Milestone 5 — History and collections
- Persist redacted request/response records.
- Search, filter, paginate, delete.
- Saved request definitions and collections.
- Replay with secrets re-entered.
**Exit:** persistence and ownership tests pass.

## Milestone 6 — Inbound catcher
- Create/rotate/revoke catcher token.
- Public catcher route.
- Method, payload, rate, and concurrency controls.
- Event persistence and detail UI.
- Configurable safe response.
**Exit:** external test sender can post to catcher; event appears only to owner.

## Milestone 7 — n8n experience
- n8n help panel.
- Test/Production URL guidance.
- Troubleshooting content.
- Test both outbound-to-n8n and n8n-to-catcher directions.
**Exit:** documented end-to-end n8n test scenarios pass.

## Milestone 8 — Super Admin
- Aggregate overview.
- User list and status management.
- Usage analytics.
- Audit logs.
**Exit:** admin cannot access private payloads through admin routes/UI.

## Milestone 9 — Production hardening
- Security review.
- Load and concurrency tests.
- Backup/restore test.
- Error and abuse monitoring.
- Deployment guide and rollback plan.
**Exit:** release checklist in document 15 passes.

## Agent execution protocol
At the end of each milestone:
1. Summarize files changed.
2. List commands/tests run and results.
3. List known issues.
4. Update `TASKS.md`.
5. Update relevant documentation.
6. Ask for approval before starting the next milestone unless the owner has explicitly authorized continuous execution.
