# 04 — Technology Stack and Coding Standards

## Required stack
| Layer | Technology |
|---|---|
| Markup | HTML5 |
| Styling | Tailwind CSS |
| Browser logic | Vanilla JavaScript |
| Async requests | Fetch API to own backend |
| Backend | PHP 8.2+ |
| Architecture | OOP, custom lightweight MVC |
| Database | MySQL 8.0+ |
| Database access | PDO |
| Outbound HTTP | PHP cURL |
| Web server | Apache or LiteSpeed with PHP support |
| Runtime | Linux VPS |

## Prohibited unless explicitly approved
React, Vue, Angular, Svelte, Laravel, Symfony, a Node.js backend, unnecessary heavy frameworks, paid APIs, and paid-only features.

## PHP standards
- Use `declare(strict_types=1);` in PHP files.
- Use namespaces and PSR-4-style autoloading where practical.
- Use typed properties, parameter types, and return types.
- Use exceptions for exceptional failures; map them to safe application errors.
- Never echo from Models or Services.
- Do not put SQL in Controllers or Views.
- Use PDO prepared statements for all dynamic SQL.
- Use transactions for multi-step data changes.
- Use password API functions, not custom password hashing.
- Use `json_encode()` with appropriate error handling.
- Do not trust `$_GET`, `$_POST`, `$_COOKIE`, or request headers.

## JavaScript standards
- Vanilla JavaScript only.
- Use modular files and avoid polluting the global scope.
- Use `textContent` for untrusted text; avoid unsafe `innerHTML`.
- Validate forms client-side for usability, then validate again server-side.
- Handle loading, success, empty, and error states.
- Never put API secrets or database credentials in browser code.
- Use Fetch API with CSRF token and same-origin credentials where required.

## Tailwind and UI
- Use a consistent spacing, typography, color, and component system.
- Keep the interface responsive.
- Use accessible labels, focus states, keyboard navigation, and contrast.
- For a quick prototype, Tailwind CDN may be used. Before production, pin versions and preferably serve a compiled/self-hosted CSS asset if a build pipeline is approved.
- Do not rely on remote assets for critical functionality.

## Database standards
- InnoDB and utf8mb4.
- UTC timestamps.
- Foreign keys where appropriate.
- Index foreign keys and common filter columns.
- Use migrations/versioned SQL.
- Avoid storing duplicate derived data unless needed for reporting.
- JSON columns are suitable for structured headers/parameters, but raw response bodies must also support non-JSON text.

## Environment and configuration
- Use `.env` or server environment variables.
- Keep `.env` outside the public document root where possible.
- Provide `.env.example` with placeholders only.
- Never commit secrets.
- Separate development and production configuration.
