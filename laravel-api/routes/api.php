<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\LabelController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware(['auth:api', 'throttle:api'])->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);

    // Tenant-scoped routes
    Route::middleware('tenant')->group(function () {
        Route::apiResource('workspaces', WorkspaceController::class);
        Route::apiResource('projects', ProjectController::class);
        Route::apiResource('tasks', TaskController::class);

        // Task comments
        Route::apiResource('tasks.comments', TaskCommentController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Labels per project
        Route::apiResource('projects.labels', LabelController::class)
            ->only(['index', 'store', 'destroy']);
    });
});
