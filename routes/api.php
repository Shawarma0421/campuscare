<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BackupController;
use App\Http\Controllers\Api\V1\BookmarkController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\IssueController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public (rate-limited to slow down password guessing)
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Public lookups (needed by the register and report-issue forms)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/departments', [DepartmentController::class, 'index']);

    // Logged-in users only
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Own profile
        Route::patch('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1');

        // Issues
        Route::apiResource('issues', IssueController::class);
        Route::patch('/issues/{issue}/status', [IssueController::class, 'updateStatus']);
        Route::patch('/issues/{issue}/assign', [IssueController::class, 'assign'])->middleware('role:admin');

        // Follow / unfollow issues
        Route::get('/bookmarks', [BookmarkController::class, 'index']);
        Route::put('/issues/{issue}/bookmark', [BookmarkController::class, 'store']);
        Route::delete('/issues/{issue}/bookmark', [BookmarkController::class, 'destroy']);

        // Feedback on resolved issues
        Route::get('/issues/{issue}/feedback', [FeedbackController::class, 'show']);
        Route::post('/issues/{issue}/feedback', [FeedbackController::class, 'store'])->middleware('throttle:10,1');

        // Comments
        Route::get('/issues/{issue}/comments', [CommentController::class, 'index']);
        Route::post('/issues/{issue}/comments', [CommentController::class, 'store'])->middleware('throttle:30,1');
        Route::patch('/comments/{comment}/moderation', [CommentController::class, 'moderate']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        // Dashboards
        Route::get('/staff/counts', [AnalyticsController::class, 'staffCounts'])->middleware('role:staff,admin');
        Route::get('/admin/analytics', [AnalyticsController::class, 'admin'])->middleware('role:admin');

        // Admin: users, audit log, settings, backups, categories and departments
        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}', [UserController::class, 'update']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            Route::get('/settings', [SettingController::class, 'index']);
            Route::patch('/settings/{setting:key}', [SettingController::class, 'update']);
            Route::get('/admin/backups', [BackupController::class, 'index']);
            Route::post('/admin/backups', [BackupController::class, 'store']);
            Route::post('/admin/backups/{name}/restore', [BackupController::class, 'restore'])
                ->where('name', 'backup-[0-9]{8}-[0-9]{6}\.json');
            Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
            Route::apiResource('departments', DepartmentController::class)->except(['index', 'show']);
        });
    });
});
