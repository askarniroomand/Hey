<?php
declare(strict_types=1);

use Hey\Core\Router;
use Hey\Middleware\AuthMiddleware;
use Hey\Middleware\AdminMiddleware;
use Hey\Middleware\RateLimitMiddleware;
use Hey\Modules\Auth\AuthController;
use Hey\Modules\User\UserController;
use Hey\Modules\Reminder\ReminderController;
use Hey\Modules\Category\CategoryController;
use Hey\Modules\AI\AIController;
use Hey\Modules\Ads\AdsController;
use Hey\Modules\AppVersion\AppVersionController;
use Hey\Modules\Health\HealthController;
use Hey\Modules\File\FileController;
use Hey\Modules\Admin\AdminAuthController;
use Hey\Modules\Admin\AdminDashboardController;
use Hey\Modules\Admin\AdminExtraController;

/** @var Router $router */

$auth = [RateLimitMiddleware::class, AuthMiddleware::class];
$admin = [RateLimitMiddleware::class, AuthMiddleware::class, AdminMiddleware::class];
$public = [RateLimitMiddleware::class];

// Health
$router->get('/v1/health', [HealthController::class, 'ping'], $public);
$router->get('/v1/health/detailed', [HealthController::class, 'detailed'], $public);

// Auth
$router->post('/v1/auth/register', [AuthController::class, 'register'], $public);
$router->post('/v1/auth/login', [AuthController::class, 'login'], $public);
$router->post('/v1/auth/refresh', [AuthController::class, 'refresh'], $public);
$router->post('/v1/auth/logout', [AuthController::class, 'logout'], $auth);
$router->get('/v1/auth/me', [AuthController::class, 'me'], $auth);

// User
$router->put('/v1/user/profile', [UserController::class, 'updateProfile'], $auth);
$router->post('/v1/user/onboarding', [UserController::class, 'onboarding'], $auth);
$router->put('/v1/user/settings', [UserController::class, 'updateSettings'], $auth);
$router->post('/v1/user/avatar', [UserController::class, 'uploadAvatar'], $auth);
$router->post('/v1/user/password', [UserController::class, 'changePassword'], $auth);
$router->post('/v1/user/device', [UserController::class, 'registerDevice'], $auth);
$router->get('/v1/user/dashboard', [UserController::class, 'dashboard'], $auth);
$router->get('/v1/user/broadcasts', [UserController::class, 'broadcasts'], $auth);

// Categories
$router->get('/v1/categories', [CategoryController::class, 'index'], $auth);
$router->post('/v1/categories', [CategoryController::class, 'store'], $auth);
$router->put('/v1/categories/{id}', [CategoryController::class, 'update'], $auth);
$router->delete('/v1/categories/{id}', [CategoryController::class, 'destroy'], $auth);

// Reminders
$router->get('/v1/reminders', [ReminderController::class, 'index'], $auth);
$router->get('/v1/reminders/today', [ReminderController::class, 'today'], $auth);
$router->get('/v1/reminders/{id}', [ReminderController::class, 'show'], $auth);
$router->post('/v1/reminders', [ReminderController::class, 'store'], $auth);
$router->put('/v1/reminders/{id}', [ReminderController::class, 'update'], $auth);
$router->delete('/v1/reminders/{id}', [ReminderController::class, 'destroy'], $auth);
$router->post('/v1/reminders/{id}/action', [ReminderController::class, 'action'], $auth);
$router->post('/v1/reminders/{id}/attach', [ReminderController::class, 'attach'], $auth);

// AI (token never on client)
$router->post('/v1/ai/chat', [AIController::class, 'chat'], $auth);
$router->post('/v1/ai/parse-reminder', [AIController::class, 'parseReminder'], $auth);
$router->get('/v1/ai/digest', [AIController::class, 'digest'], $auth);
$router->post('/v1/ai/digest', [AIController::class, 'digest'], $auth);
$router->get('/v1/ai/habits', [AIController::class, 'habits'], $auth);
$router->post('/v1/ai/analyze-behavior', [AIController::class, 'analyzeBehavior'], $auth);
$router->post('/v1/ai/suggest-schedule', [AIController::class, 'suggestSchedule'], $auth);
$router->get('/v1/ai/conversations', [AIController::class, 'conversations'], $auth);
$router->get('/v1/ai/conversations/{id}/messages', [AIController::class, 'messages'], $auth);

// Ads
$router->get('/v1/ads', [AdsController::class, 'active'], $auth);
$router->post('/v1/ads/event', [AdsController::class, 'event'], $auth);

// App
$router->get('/v1/app/version', [AppVersionController::class, 'check'], $public);
$router->get('/v1/app/settings', [AppVersionController::class, 'publicSettings'], $public);

// Files
$router->get('/v1/files/{id}', [FileController::class, 'show'], $auth);

// Admin Auth
$router->post('/v1/admin/auth/login', [AdminAuthController::class, 'login'], $public);

// Admin
$router->get('/v1/admin/dashboard', [AdminDashboardController::class, 'stats'], $admin);
$router->get('/v1/admin/users', [AdminDashboardController::class, 'users'], $admin);
$router->post('/v1/admin/users/{id}/toggle', [AdminDashboardController::class, 'toggleUser'], $admin);
$router->get('/v1/admin/reminders', [AdminDashboardController::class, 'reminders'], $admin);
$router->post('/v1/admin/ai/analyze', [AdminDashboardController::class, 'aiAnalyze'], $admin);
$router->post('/v1/admin/ai/notification-copy', [AdminDashboardController::class, 'generateNotificationCopy'], $admin);
$router->get('/v1/admin/settings', [AdminDashboardController::class, 'settings'], $admin);
$router->post('/v1/admin/settings', [AdminDashboardController::class, 'settings'], $admin);
$router->get('/v1/admin/logs', [AdminDashboardController::class, 'logs'], $admin);
$router->get('/v1/admin/notifications', [AdminDashboardController::class, 'notifications'], $admin);
$router->post('/v1/admin/notifications', [AdminDashboardController::class, 'notifications'], $admin);
$router->post('/v1/admin/notifications/{id}/send', [AdminDashboardController::class, 'sendNotification'], $admin);
$router->get('/v1/admin/ads', [AdminDashboardController::class, 'ads'], $admin);
$router->post('/v1/admin/ads', [AdminDashboardController::class, 'ads'], $admin);
$router->post('/v1/admin/ads/{id}/toggle', [AdminDashboardController::class, 'toggleAd'], $admin);

// Admin extras
$router->get('/v1/admin/backups', [AdminExtraController::class, 'backups'], $admin);
$router->post('/v1/admin/backups', [AdminExtraController::class, 'backups'], $admin);
$router->get('/v1/admin/roles', [AdminExtraController::class, 'roles'], $admin);
$router->get('/v1/admin/permissions', [AdminExtraController::class, 'permissions'], $admin);
$router->get('/v1/admin/files', [AdminExtraController::class, 'files'], $admin);
$router->get('/v1/admin/versions', [AdminExtraController::class, 'versions'], $admin);
$router->post('/v1/admin/versions', [AdminExtraController::class, 'versions'], $admin);
$router->post('/v1/admin/password', [AdminExtraController::class, 'changePassword'], $admin);
$router->get('/v1/admin/users/inactive', [AdminExtraController::class, 'inactiveUsers'], $admin);
$router->get('/v1/admin/ai/usage', [AdminExtraController::class, 'aiUsage'], $admin);
