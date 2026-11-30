<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RequirementController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// `role` with no arguments = any signed-in ACTIVE user.
Route::middleware(['auth:sanctum', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me/password', [AuthController::class, 'changePassword'])->middleware('throttle:6,1');
    Route::get('/dashboard', DashboardController::class);

    // Reading requirements: visibility is enforced per role inside the model scope.
    Route::get('/requirements', [RequirementController::class, 'index']);
    Route::get('/requirements/{requirement}', [RequirementController::class, 'show']);
    Route::get('/requirements/{requirement}/versions', [RequirementController::class, 'versions']);
    Route::get('/requirements/{requirement}/versions/{versionNo}', [RequirementController::class, 'version'])->whereNumber('versionNo');
    Route::get('/requirements/{requirement}/compare', [RequirementController::class, 'compare']);

    // Monitoring: instructor (own), class rep (own section), coordinator, admin.
    Route::get('/requirements/{requirement}/versions/{versionNo}/acknowledgments', [MonitoringController::class, 'show'])
        ->whereNumber('versionNo')
        ->middleware('role:instructor,class_representative,coordinator,administrator');

    // Instructor only: create / modify / archive / preview targets.
    Route::middleware('role:instructor')->group(function () {
        Route::post('/requirements', [RequirementController::class, 'store']);
        Route::put('/requirements/{requirement}', [RequirementController::class, 'update']);
        Route::patch('/requirements/{requirement}/archive', [RequirementController::class, 'archive']);
        Route::post('/affected-preview', [RequirementController::class, 'affectedPreview']);
    });

    // Student side: notification center + acknowledgment.
    Route::middleware('role:student,class_representative')->prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::post('/read-all', [NotificationController::class, 'readAll']);
        Route::post('/{notification}/open', [NotificationController::class, 'open']);
        Route::post('/{notification}/acknowledge', [NotificationController::class, 'acknowledge']);
    });

    // Administrator: accounts, sections, groups, audit trail.
    Route::middleware('role:administrator')->prefix('admin')->group(function () {
        Route::get('/users/next-id-number', [UserController::class, 'nextIdNumber']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);

        Route::get('/sections', [SectionController::class, 'index']);
        Route::post('/sections', [SectionController::class, 'store']);
        Route::get('/sections/{section}', [SectionController::class, 'show']);
        Route::patch('/sections/{section}', [SectionController::class, 'update']);
        Route::post('/sections/{section}/members', [SectionController::class, 'addMembers']);
        Route::delete('/sections/{section}/members/{student}', [SectionController::class, 'removeMember']);
        Route::post('/sections/{section}/groups', [SectionController::class, 'storeGroup']);
        Route::post('/sections/{section}/groups/{group}/members', [SectionController::class, 'addGroupMembers']);
        Route::delete('/sections/{section}/groups/{group}/members/{student}', [SectionController::class, 'removeGroupMember']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);
    });
});
