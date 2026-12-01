<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\Admin\CollectionTeamController;
use App\Http\Controllers\Api\Admin\PickupManagementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PickupRequestController;
use App\Http\Controllers\Api\Staff\TaskAssignmentController;
use App\Http\Controllers\Api\WasteCategoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (ไม่ต้องเข้าสู่ระบบ)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/waste-categories', [WasteCategoryController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes (ต้องเข้าสู่ระบบ)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // ข้อมูลผู้ใช้ & ออกจากระบบ
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // ผู้ขอรับบริการ: จัดการที่อยู่รับขยะ
    Route::apiResource('addresses', AddressController::class)->except(['show']);

    // ผู้ขอรับบริการ: จัดการคำขอรับขยะและติดตามสถานะ (CRUD)
    Route::get('/pickup-requests', [PickupRequestController::class, 'index']);
    Route::post('/pickup-requests', [PickupRequestController::class, 'store']);
    Route::get('/pickup-requests/{pickupRequest}', [PickupRequestController::class, 'show']);
    Route::match(['put', 'patch', 'post'], '/pickup-requests/{pickupRequest}', [PickupRequestController::class, 'update']);
    Route::delete('/pickup-requests/{pickupRequest}', [PickupRequestController::class, 'destroy']);
    Route::post('/pickup-requests/{pickupRequest}/cancel', [PickupRequestController::class, 'cancel']);

    // การแจ้งเตือน (Notifications)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    /*
    |--------------------------------------------------------------------------
    | Staff / ทีมเก็บขยะ (Role: staff, admin)
    |--------------------------------------------------------------------------
    */
    Route::prefix('staff')->middleware('role:staff,admin')->group(function () {
        Route::get('/assignments', [TaskAssignmentController::class, 'index']);
        Route::get('/assignments/{pickupAssignment}', [TaskAssignmentController::class, 'show']);
        Route::post('/assignments/{pickupAssignment}/accept', [TaskAssignmentController::class, 'accept']);
        Route::post('/assignments/{pickupAssignment}/start', [TaskAssignmentController::class, 'start']);
        Route::post('/assignments/{pickupAssignment}/complete', [TaskAssignmentController::class, 'complete']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin / เจ้าหน้าที่แอดมิน (Role: admin)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // ภาพรวมระบบและประสิทธิภาพการเก็บขยะ
        Route::get('/dashboard', [PickupManagementController::class, 'dashboard']);

        // จัดการประเภทขยะ
        Route::post('/waste-categories', [WasteCategoryController::class, 'store']);
        Route::put('/waste-categories/{wasteCategory}', [WasteCategoryController::class, 'update']);
        Route::delete('/waste-categories/{wasteCategory}', [WasteCategoryController::class, 'destroy']);

        // ตรวจสอบ อนุมัติ นัดหมาย มอบหมาย และ CRUD คำขอรับขยะ
        Route::get('/pickup-requests', [PickupManagementController::class, 'index']);
        Route::post('/pickup-requests', [PickupManagementController::class, 'store']);
        Route::get('/pickup-requests/{pickupRequest}', [PickupManagementController::class, 'show']);
        Route::put('/pickup-requests/{pickupRequest}', [PickupManagementController::class, 'update']);
        Route::delete('/pickup-requests/{pickupRequest}', [PickupManagementController::class, 'destroy']);
        Route::post('/pickup-requests/{pickupRequest}/request-info', [PickupManagementController::class, 'requestInformation']);
        Route::post('/pickup-requests/{pickupRequest}/approve', [PickupManagementController::class, 'approve']);
        Route::post('/pickup-requests/{pickupRequest}/schedule', [PickupManagementController::class, 'schedule']);
        Route::post('/pickup-requests/{pickupRequest}/assign', [PickupManagementController::class, 'assignTeam']);
        Route::post('/pickup-requests/{pickupRequest}/cancel', [PickupManagementController::class, 'cancel']);

        // จัดการทีมเก็บขยะและสมาชิกในทีม (CRUD)
        Route::get('/collection-teams', [CollectionTeamController::class, 'index']);
        Route::post('/collection-teams', [CollectionTeamController::class, 'store']);
        Route::put('/collection-teams/{collectionTeam}', [CollectionTeamController::class, 'update']);
        Route::delete('/collection-teams/{collectionTeam}', [CollectionTeamController::class, 'destroy']);
        Route::post('/collection-teams/{collectionTeam}/members', [CollectionTeamController::class, 'addMember']);
        Route::delete('/collection-teams/{collectionTeam}/members/{user}', [CollectionTeamController::class, 'removeMember']);
    });
});
