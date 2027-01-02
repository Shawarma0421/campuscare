<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookmarkController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\IssueController;
use App\Http\Controllers\Api\V1\NotificationController;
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
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        // Dashboards
        Route::get('/staff/counts', [AnalyticsController::class, 'staffCounts'])->middleware('role:staff,admin');
        Route::get('/admin/analytics', [AnalyticsController::class, 'admin'])->middleware('role:admin');

        // Admin: manage users, categories and departments
        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}', [UserController::class, 'update']);
            Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
            Route::apiResource('departments', DepartmentController::class)->except(['index', 'show']);
        });
    });
});
