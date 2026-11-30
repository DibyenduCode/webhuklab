# 12 — UI/UX Guidelines

## Design direction
A clean, minimal developer utility. Prioritize the request editor and response inspector. Use a neutral light theme initially with an optional dark theme later. Avoid excessive gradients, decorative cards, and marketing-heavy layouts inside the app.

## Main navigation
- Dashboard
- New Request
- Request History
- Webhook Catchers
- Collections
- Settings
- Admin (only for Super Admin)

## Dashboard
Show:
- New Request primary action.
- Create Catcher primary/secondary action.
- Recent outbound requests.
- Recent inbound events.
- Simple usage summary.
- Helpful n8n quick-start card.

## Outbound request workspace
Suggested layout:
1. Method selector.
2. URL input.
3. Send button.
4. Tabs: Params, Headers, Body, Auth.
5. Response panel below or beside request editor.
6. Response tabs: Pretty, Raw, JSON tree, Headers.
7. Metadata row: status, duration, response size.

The interface must remain usable on smaller screens by stacking panels vertically.

## Inbound catcher workspace
- List of catchers with name, active state, last received time, event count.
- Create catcher flow with name and allowed methods.
- Reveal full URL once at creation; include copy action.
- Event list with method, time, content type, body size.
- Event detail with escaped raw body and redacted headers.
- Disable, rotate, and delete actions with confirmation.

## History
- Filters for direction, method, status, date range, and search.
- Paginated list.
- Detail view with request and response sections.
- Replay and delete actions.
- Clearly identify redacted secrets.

## Admin UI
- Overview cards for aggregate usage.
- User table with search and status filter.
- User detail with metadata and aggregate usage only.
- Admin audit log.
- Do not include payload inspection UI.

## Interaction states
Every interactive component must implement:
- idle;
- loading;
- success;
- empty;
- error;
- disabled where applicable.

## Accessibility
- Semantic landmarks and headings.
- Labels for every input.
- Keyboard-accessible tabs and menus.
- Visible focus styles.
- Sufficient contrast.
- Do not communicate status by color alone.
- Announce async results to assistive technology.

## Content and terminology
Use consistent labels:
- “Send” for outbound execution.
- “Catcher URL” for inbound endpoint.
- “Captured event” for an inbound request.
- “Request history” for outbound history.
- “Response” for target's HTTP response.
- “Transport error” for DNS/TLS/timeout failures.
Avoid claiming a webhook “succeeded” solely because a 2xx response was received; show the actual HTTP status.
