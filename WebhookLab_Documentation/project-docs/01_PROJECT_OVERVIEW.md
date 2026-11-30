# 01 — Project Overview

## Product
**Name:** WebhookLab  
**Category:** Free web-based webhook and HTTP testing utility  
**Tagline:** Build, send, capture, inspect, and replay webhooks.  
**Primary audience:** n8n automation builders, backend developers, API learners, and technical teams.

## Vision
Make webhook debugging accessible through a focused browser-based tool. A user can send an HTTP request to an external endpoint, inspect the exact response, and preserve a useful history. A user can also create an inbound capture endpoint and inspect requests sent to it by another system.

## Problem
Developers often switch between API clients, terminal commands, n8n execution screens, and temporary request-bin services. They need a simple place to:
- construct and send HTTP requests;
- inspect status, headers, body, latency, and errors;
- validate and format JSON;
- preserve and replay test requests;
- receive and inspect incoming webhook events;
- debug n8n Test and Production webhook URLs.

## Product pillars
1. **Outbound Tester:** send HTTP requests to external endpoints.
2. **Inbound Catcher:** create unique URLs that receive external webhook calls.
3. **History & Collections:** save, search, inspect, and replay request records.

## Product principles
- Free for all users; no subscriptions, paid tiers, or premium features.
- Simple, fast, and developer-focused.
- Privacy by default: payloads belong to the owning user.
- Safe by design: protect the platform from SSRF, abuse, and data leakage.
- Useful without requiring an n8n account; n8n is a priority integration, not a hard dependency.

## Roles
- `user`: manages their own requests, captures, collections, profile, and history.
- `super_admin`: manages platform accounts and views aggregate operational analytics.

## MVP definition
MVP includes authentication, outbound HTTP testing, inbound webhook catcher, response inspection, permanent user-controlled history, basic collections, n8n guidance, and a Super Admin monitoring area.

## Success measures
- User can register and run a successful outbound test.
- User can create a catcher URL and receive an external test event.
- Request and capture history is reliably persisted and isolated by user.
- Admin can understand platform usage without reading private payloads.
- No critical SSRF, cross-user access, authentication, or secret-leakage vulnerabilities remain.

## Out of scope
- Full Postman feature parity.
- Team workspaces and collaboration.
- Paid plans, billing, or usage-based pricing.
- AI-generated debugging.
- Workflow execution or hosting of n8n.
- Guaranteed delivery/retry queue for inbound webhooks.
