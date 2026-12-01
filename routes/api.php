<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CatcherController;
use App\Controllers\CollectionController;
use App\Controllers\HistoryController;
use App\Controllers\HomeController;
use App\Controllers\OutboundController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\UserOnlyMiddleware;

/** @var \App\Core\Router $router */

// Public API
$router->get('/api/health', [HomeController::class, 'apiHealth']);

// Auth API
$router->post('/api/auth/register', [AuthController::class, 'apiRegister'], [CsrfMiddleware::class]);
$router->post('/api/auth/login', [AuthController::class, 'apiLogin'], [CsrfMiddleware::class]);
$router->post('/api/auth/logout', [AuthController::class, 'apiLogout'], [CsrfMiddleware::class]);
$router->post('/api/auth/forgot-password', [AuthController::class, 'forgotPassword'], [CsrfMiddleware::class]);
$router->post('/api/auth/reset-password', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class]);

// Authenticated Account API
$router->group(['middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('/api/me', [AuthController::class, 'apiMe']);
    $router->patch('/api/me', [AuthController::class, 'apiUpdateMe'], [CsrfMiddleware::class]);
});

// Standard User Workspace API (Separated from Super Admin)
$router->group(['middleware' => [AuthMiddleware::class, UserOnlyMiddleware::class]], function ($router) {

    // Outbound Requests
    $router->post('/api/requests/execute', [OutboundController::class, 'execute'], [CsrfMiddleware::class]);

    // Inbound Catchers
    $router->get('/api/catchers', [CatcherController::class, 'apiList']);
    $router->post('/api/catchers', [CatcherController::class, 'apiCreate'], [CsrfMiddleware::class]);
    $router->post('/api/catchers/{id}/rotate', [CatcherController::class, 'apiRotate'], [CsrfMiddleware::class]);
    $router->delete('/api/catchers/{id}', [CatcherController::class, 'apiDelete']);
    $router->get('/api/catchers/{id}/events', [CatcherController::class, 'apiEvents']);
    $router->get('/api/catchers/{id}/events/{eventId}', [CatcherController::class, 'apiEventDetail']);
    $router->delete('/api/catchers/{id}/events/{eventId}', [CatcherController::class, 'apiDeleteEvent']);

    // Request History
    $router->get('/api/history', [HistoryController::class, 'apiList']);
    $router->get('/api/history/{id}', [HistoryController::class, 'apiDetail']);
    $router->delete('/api/history/{id}', [HistoryController::class, 'apiDelete']);
    $router->post('/api/history/{id}/replay', [HistoryController::class, 'apiReplay'], [CsrfMiddleware::class]);
    $router->delete('/api/history', [HistoryController::class, 'apiClear']);

    // Collections
    $router->get('/api/collections', [CollectionController::class, 'apiListCollections']);
    $router->post('/api/collections', [CollectionController::class, 'apiCreateCollection'], [CsrfMiddleware::class]);
    $router->patch('/api/collections/{id}', [CollectionController::class, 'apiUpdateCollection'], [CsrfMiddleware::class]);
    $router->delete('/api/collections/{id}', [CollectionController::class, 'apiDeleteCollection']);
    $router->post('/api/collections/{id}/requests', [CollectionController::class, 'apiAddRequestToCollection'], [CsrfMiddleware::class]);

    // Saved Requests
    $router->get('/api/saved-requests', [CollectionController::class, 'apiListSavedRequests']);
    $router->post('/api/saved-requests', [CollectionController::class, 'apiCreateSavedRequest'], [CsrfMiddleware::class]);
    $router->delete('/api/saved-requests/{id}', [CollectionController::class, 'apiDeleteSavedRequest']);
});

// Super Admin API
$router->group(['middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function ($router) {
    $router->get('/api/admin/overview', [AdminController::class, 'apiOverview']);
    $router->get('/api/admin/users', [AdminController::class, 'apiUsers']);
    $router->get('/api/admin/users/{id}', [AdminController::class, 'apiUserDetail']);
    $router->patch('/api/admin/users/{id}/status', [AdminController::class, 'apiUpdateStatus'], [CsrfMiddleware::class]);
    $router->patch('/api/admin/users/{id}/password', [AdminController::class, 'apiChangeUserPassword'], [CsrfMiddleware::class]);
    $router->patch('/api/admin/users/{id}/plan', [AdminController::class, 'apiAssignUserPlan'], [CsrfMiddleware::class]);
    $router->get('/api/admin/plans', [AdminController::class, 'apiListPlans']);
    $router->post('/api/admin/plans/mode', [AdminController::class, 'apiSetPlatformMode'], [CsrfMiddleware::class]);
    $router->post('/api/admin/plans', [AdminController::class, 'apiCreatePlan'], [CsrfMiddleware::class]);
    $router->get('/api/admin/smtp', [AdminController::class, 'apiGetSmtpSettings']);
    $router->post('/api/admin/smtp', [AdminController::class, 'apiSaveSmtpSettings'], [CsrfMiddleware::class]);
    $router->post('/api/admin/smtp/test', [AdminController::class, 'apiTestSmtpSettings'], [CsrfMiddleware::class]);
    $router->get('/api/admin/audit-logs', [AdminController::class, 'apiAuditLogs']);
});
