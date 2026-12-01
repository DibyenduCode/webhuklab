<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CatcherController;
use App\Controllers\CollectionController;
use App\Controllers\DashboardController;
use App\Controllers\HistoryController;
use App\Controllers\HomeController;
use App\Controllers\OutboundController;
use App\Controllers\SettingsController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\UserOnlyMiddleware;

/** @var \App\Core\Router $router */

// Public / Landing
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);
$router->get('/integrations/n8n', [App\Controllers\IntegrationController::class, 'showN8nGuide']);

// Public Unauthenticated Webhook Catcher Endpoint
$router->any('/catch/{token}', [CatcherController::class, 'catch']);

// Guest Auth Routes
$router->group(['middleware' => [GuestMiddleware::class]], function ($router) {
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
    $router->get('/login/otp', [AuthController::class, 'showLoginOtp']);
    $router->post('/login/otp/send', [AuthController::class, 'sendLoginOtp'], [CsrfMiddleware::class]);
    $router->post('/login/otp/verify', [AuthController::class, 'verifyLoginOtp'], [CsrfMiddleware::class]);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword'], [CsrfMiddleware::class]);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class]);
});

// Email Verification via OTP (accessible both before and during verification session)
$router->get('/verify-email', [AuthController::class, 'showVerifyEmail']);
$router->post('/verify-email', [AuthController::class, 'verifyEmail'], [CsrfMiddleware::class]);
$router->post('/verify-email/resend', [AuthController::class, 'resendVerificationOtp'], [CsrfMiddleware::class]);

// Authenticated Routes (Shared Account & Session)
$router->group(['middleware' => [AuthMiddleware::class]], function ($router) {
    $router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);

    // Profile & Settings
    $router->get('/settings/profile', [SettingsController::class, 'showProfile']);
    $router->post('/settings/profile', [SettingsController::class, 'updateProfile'], [CsrfMiddleware::class]);
    $router->post('/settings/password', [SettingsController::class, 'changePassword'], [CsrfMiddleware::class]);
    $router->post('/settings/account/delete', [SettingsController::class, 'deleteAccount'], [CsrfMiddleware::class]);
});

// Standard User Workspace Routes (Separated from Super Admin)
$router->group(['middleware' => [AuthMiddleware::class, UserOnlyMiddleware::class]], function ($router) {
    $router->get('/dashboard', [DashboardController::class, 'index']);

    // Outbound Request Workspace
    $router->get('/requests/new', [OutboundController::class, 'showWorkspace']);

    // Inbound Catchers
    $router->get('/catchers', [CatcherController::class, 'showCatchers']);
    $router->get('/catchers/new', [CatcherController::class, 'showCreate']);
    $router->post('/catchers', [CatcherController::class, 'create'], [CsrfMiddleware::class]);
    $router->get('/catchers/{id}', [CatcherController::class, 'showDetail']);
    $router->get('/catchers/{id}/events/{eventId}', [CatcherController::class, 'showEventDetail']);
    $router->post('/catchers/{id}/rotate', [CatcherController::class, 'rotate'], [CsrfMiddleware::class]);
    $router->post('/catchers/{id}/toggle', [CatcherController::class, 'toggle'], [CsrfMiddleware::class]);
    $router->post('/catchers/{id}/delete', [CatcherController::class, 'delete'], [CsrfMiddleware::class]);
    $router->post('/catchers/{id}/events/{eventId}/delete', [CatcherController::class, 'deleteEvent'], [CsrfMiddleware::class]);

    // Request History
    $router->get('/history', [HistoryController::class, 'showHistory']);
    $router->get('/history/{id}', [HistoryController::class, 'showDetail']);
    $router->post('/history/{id}/delete', [HistoryController::class, 'delete'], [CsrfMiddleware::class]);
    $router->post('/history/clear', [HistoryController::class, 'clearAll'], [CsrfMiddleware::class]);

    // Collections & Saved Requests
    $router->get('/collections', [CollectionController::class, 'showCollections']);
    $router->post('/collections', [CollectionController::class, 'createCollection'], [CsrfMiddleware::class]);
    $router->post('/collections/{id}/delete', [CollectionController::class, 'deleteCollection'], [CsrfMiddleware::class]);
});

// Super Admin Portal
$router->group(['middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function ($router) {
    $router->get('/admin', [AdminController::class, 'showOverview']);
    $router->get('/admin/users', [AdminController::class, 'showUsers']);
    $router->get('/admin/users/{id}', [AdminController::class, 'showUserDetail']);
    $router->post('/admin/users/{id}/status', [AdminController::class, 'updateStatus'], [CsrfMiddleware::class]);
    $router->post('/admin/users/{id}/password', [AdminController::class, 'changeUserPassword'], [CsrfMiddleware::class]);
    $router->post('/admin/users/{id}/plan', [AdminController::class, 'assignUserPlan'], [CsrfMiddleware::class]);
    $router->get('/admin/plans', [AdminController::class, 'showPlans']);
    $router->post('/admin/plans/mode', [AdminController::class, 'updatePlatformMode'], [CsrfMiddleware::class]);
    $router->post('/admin/plans/create', [AdminController::class, 'createPlan'], [CsrfMiddleware::class]);
    $router->post('/admin/plans/{id}/update', [AdminController::class, 'updatePlan'], [CsrfMiddleware::class]);
    $router->post('/admin/plans/{id}/delete', [AdminController::class, 'deletePlan'], [CsrfMiddleware::class]);
    $router->get('/admin/smtp', [AdminController::class, 'showSmtpSettings']);
    $router->post('/admin/smtp', [AdminController::class, 'saveSmtpSettings'], [CsrfMiddleware::class]);
    $router->post('/admin/smtp/test', [AdminController::class, 'testSmtpSettings'], [CsrfMiddleware::class]);
    $router->get('/admin/audit-logs', [AdminController::class, 'showAuditLogs']);
});

