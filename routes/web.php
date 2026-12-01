<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Web\WastePickupPortalController;
use Illuminate\Support\Facades\Route;

// หน้าแรก (/) พาไปยังฝั่งผู้ขอรับบริการ (User) โดยตรง ไม่เอามารวมกับ Admin
Route::get('/', [WastePickupPortalController::class, 'home'])->name('home');

// พาทหลักของแต่ละฝั่ง (/user, /staff, /admin) แยกกันชัดเจน
Route::get('/user', [WastePickupPortalController::class, 'userEntry'])->name('user.entry');
Route::get('/staff', [WastePickupPortalController::class, 'staffEntry'])->name('portal.staff');
Route::get('/admin', [WastePickupPortalController::class, 'adminEntry'])->name('portal.admin');

Route::post('/dev/switch-user', [WastePickupPortalController::class, 'switchUser'])->name('dev.switch-user');

// =========================================================================
// พาทสำหรับเข้าสู่ระบบรวมหน้าเดียว (/login และ /portal/login)
// =========================================================================
Route::post('/portal/login', [WastePickupPortalController::class, 'authenticate'])->name('portal.login');

// Redirect พาท login เดิมที่เคยแยกฝั่ง ไปยังหน้าเข้าสู่ระบบรวมหน้าเดียว (/login)
Route::redirect('/user/login', '/login')->name('user.login');
Route::redirect('/staff/login', '/login')->name('staff.login');
Route::redirect('/admin/login', '/login')->name('admin.login');

// =========================================================================
// พาทหลังเข้าสู่ระบบ แยกฝั่ง /user/*, /staff/* และ /admin/* ออกจากกัน
// =========================================================================
Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [WastePickupPortalController::class, 'index'])
        ->middleware('verified')
        ->name('dashboard');

    // ฝั่ง User (/user/*)
    Route::prefix('user')->group(function () {
        Route::get('dashboard', [WastePickupPortalController::class, 'userDashboard'])->name('user.dashboard');
        Route::get('profile', [ProfileController::class, 'edit'])->name('user.profile');
        Route::post('logout', [WastePickupPortalController::class, 'logoutUser'])->name('user.logout');
    });

    // ฝั่ง Staff (/staff/*)
    Route::prefix('staff')->group(function () {
        Route::get('dashboard', [WastePickupPortalController::class, 'staffDashboard'])->name('staff.dashboard');
        Route::get('profile', [ProfileController::class, 'edit'])->name('staff.profile');
        Route::post('logout', [WastePickupPortalController::class, 'logoutStaff'])->name('staff.logout');
    });

    // ฝั่ง Admin (/admin/*)
    Route::prefix('admin')->group(function () {
        Route::get('dashboard', [WastePickupPortalController::class, 'adminDashboard'])->name('admin.dashboard');
        Route::get('requests', [WastePickupPortalController::class, 'adminDashboard'])
            ->defaults('tab', 'requests')->name('admin.requests');
        Route::get('categories', [WastePickupPortalController::class, 'adminDashboard'])
            ->defaults('tab', 'categories')->name('admin.categories');
        Route::get('teams', [WastePickupPortalController::class, 'adminDashboard'])
            ->defaults('tab', 'teams')->name('admin.teams');
        Route::get('staff', [WastePickupPortalController::class, 'adminDashboard'])
            ->defaults('tab', 'staff')->name('admin.staff');
        Route::get('profile', [ProfileController::class, 'edit'])->name('admin.profile');
        Route::post('logout', [WastePickupPortalController::class, 'logoutAdmin'])->name('admin.logout');
    });

    // Legacy Routes
    Route::get('resident', [WastePickupPortalController::class, 'userDashboard'])->name('portal.resident');
});

require __DIR__.'/settings.php';
