# 10 — n8n Integration Guide

## Goal
Make it straightforward to test n8n Webhook nodes using WebhookLab. WebhookLab does not run n8n workflows; it sends HTTP requests to n8n and inspects the returned HTTP response. It can also act as an inbound catcher for requests sent by n8n or another service.

## n8n Webhook basics
An n8n Webhook node exposes a URL and starts a workflow when a matching HTTP request arrives. n8n commonly provides:
- **Test URL:** used while the workflow is listening in test mode. The user generally needs to click “Listen for test event” or execute the workflow in test mode before sending.
- **Production URL:** used when the workflow is saved/published and active.

Exact labels and behavior can vary by n8n version and configuration. The UI should link to official n8n documentation rather than hardcoding assumptions.

## Outbound test workflow
1. In n8n, add a Webhook node.
2. Select the HTTP method.
3. Copy the Test URL.
4. Put the workflow into test/listening mode.
5. In WebhookLab, choose the same method and paste the URL.
6. Add headers, query parameters, and JSON/raw body.
7. Send the request.
8. Inspect the n8n execution and WebhookLab's HTTP response.
9. When ready, test the Production URL with the workflow active.

## Response modes
n8n can respond in different ways depending on Webhook node response settings and use of a Respond to Webhook node. WebhookLab must not assume every workflow responds with JSON.
- A workflow may respond immediately.
- A workflow may respond when execution finishes.
- A Respond to Webhook node may define status, headers, and body.
- A workflow may return plain text, HTML, empty body, or JSON.
- A workflow may time out or close the connection.

Display the actual HTTP status, headers, and raw body. Parse JSON only when valid.

## n8n troubleshooting guidance
- 404: confirm URL, method, path, and whether the Test URL is currently registered/listening.
- 405: check method mismatch.
- 401/403: check authentication or proxy access rules.
- 500: inspect n8n execution error and node configuration.
- Timeout: check workflow duration, n8n execution settings, reverse proxy timeout, and Webhook response mode.
- Empty response: inspect response mode and whether a response node is configured.
- TLS/DNS/connection error: check DNS, certificate, firewall, and public reachability.

## Inbound catcher use
A user can paste a WebhookLab catcher URL into an n8n HTTP Request node or another system to inspect what n8n sends. The catcher stores a redacted event and returns the configured response.

## Product UI
Add a compact “Using with n8n” help panel:
- Test URL vs Production URL explanation.
- Reminder to start test listening mode.
- Method matching reminder.
- Response mode note.
- Link to official n8n Webhook documentation (maintain URL in configuration/documentation, verify current official URL before release).

## Integration constraints
Do not call private n8n APIs. Do not require an n8n credential or API key. The integration is standard HTTP over the user-provided URL.
