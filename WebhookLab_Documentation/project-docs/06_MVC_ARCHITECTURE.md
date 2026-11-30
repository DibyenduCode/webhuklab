# 06 — MVC Architecture and Project Structure

## Required separation
- **Router:** maps method/path to controller action.
- **Middleware:** authentication, role checks, CSRF, rate limiting.
- **Controller:** request parsing, validation orchestration, service call, response.
- **Service:** business rules and orchestration.
- **Model:** persistence and queries only.
- **View:** HTML rendering and presentation.
- **Core:** database, base controller, request/response, router, validation helpers.

## Suggested structure

```text
webhooklab/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── OutboundController.php
│   │   ├── CatcherController.php
│   │   ├── HistoryController.php
│   │   ├── CollectionController.php
│   │   ├── SettingsController.php
│   │   └── AdminController.php
│   ├── Middleware/
│   │   ├── AuthMiddleware.php
│   │   ├── GuestMiddleware.php
│   │   ├── AdminMiddleware.php
│   │   ├── CsrfMiddleware.php
│   │   └── RateLimitMiddleware.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── SavedRequest.php
│   │   ├── RequestHistory.php
│   │   ├── CatcherEndpoint.php
│   │   ├── CapturedEvent.php
│   │   ├── Collection.php
│   │   ├── UsageEvent.php
│   │   └── AdminAuditLog.php
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── OutboundRequestService.php
│   │   ├── HttpClientService.php
│   │   ├── UrlSafetyService.php
│   │   ├── ResponseInspectorService.php
│   │   ├── CatcherService.php
│   │   ├── HistoryService.php
│   │   ├── UsageService.php
│   │   └── AdminService.php
│   ├── Core/
│   │   ├── App.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── View.php
│   │   └── Validator.php
│   └── Views/
│       ├── layouts/
│       ├── auth/
│       ├── dashboard/
│       ├── outbound/
│       ├── catcher/
│       ├── history/
│       ├── collections/
│       ├── settings/
│       └── admin/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
│   ├── assets/css/
│   ├── assets/js/
│   ├── assets/images/
│   ├── .htaccess
│   └── index.php
├── routes/
│   ├── web.php
│   └── api.php
├── storage/
│   ├── logs/
│   └── cache/
├── tests/
├── .env.example
├── AGENTS.md
├── README.md
└── TASKS.md
```

## Dependency direction
Views -> browser endpoints; Router -> Controllers; Controllers -> Services; Services -> Models/Core adapters. Models must not call Controllers or Views. Avoid circular dependencies.

## Route registration
All routes must be declared in route files. The public catcher route is intentionally unauthenticated but must use a separate catcher-token validation flow and strict rate/size controls.

## Response conventions
Browser-facing JSON:
```json
{
  "success": true,
  "data": {},
  "message": "Request completed"
}
```
Error:
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Please check the submitted values"
  }
}
```
Never include stack traces, SQL, secrets, or raw internal diagnostics.
