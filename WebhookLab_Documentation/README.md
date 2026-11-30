# WebhookLab Documentation Pack

This package contains the complete initial product and engineering specification for WebhookLab.

## Decisions
- Product: WebhookLab
- MVP: outbound HTTP/webhook tester and inbound webhook catcher
- History: permanent until user deletes records or account
- Stack: PHP 8.2+, MySQL 8+, HTML, Tailwind CSS, vanilla JavaScript
- Architecture: OOP + strict lightweight MVC
- Pricing: 100% free, no paid tiers

## Files
- `AGENTS.md`: master instructions for Google Antigravity agents.
- `project-docs/01...15`: product, architecture, security, API, UI, roadmap, testing specifications.
- `TASKS.md`: milestone checklist.

## How to use with Antigravity
1. Extract this package into the project root.
2. Open the root folder in Google Antigravity.
3. Ask the agent to read `AGENTS.md` and all files in `project-docs/`.
4. Ask it to perform the first task in `AGENTS.md`: inspect, summarize, and propose the implementation checklist.
5. Approve milestones one at a time.

Do not ask the agent to build the whole application in one prompt. Security, especially SSRF protection, must be implemented before enabling arbitrary outbound URL requests.
