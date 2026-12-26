<?php

use App\Http\Controllers\SuperAdmin\AuthController;
use App\Http\Controllers\SuperAdmin\AdminController;
use App\Http\Controllers\Admin\CraftsmanController as AdminCraftsmanController;
use App\Http\Controllers\Admin\CraftsmanImageController;
// Admin Controllers
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DesignCodeController as AdminDesignCodeController;
use App\Http\Controllers\Admin\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\WorkOrderController as AdminWorkOrderController;
use App\Http\Controllers\Craftsman\DashboardController as CraftsmanDashboardController;
// Craftsman Controllers
use App\Http\Controllers\Craftsman\LoginController as CraftsmanLoginController;
use App\Http\Controllers\Craftsman\OrderController as CraftsmanOrderController;
use App\Http\Controllers\Craftsman\WorkOrderController as CraftsmanWorkOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Public Legal Pages
|--------------------------------------------------------------------------
*/
Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy');

Route::get('/terms-and-conditions', function () {
    return view('terms');
})->name('terms');

//Super Admin Routes 
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth:superadmin')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::resource('admins', AdminController::class);
    });
});

/*
|--------------------------------------------------------------------------
| Admin Panel Routes
|--------------------------------------------------------------------------
*/
// Guest Admin Routes
Route::middleware(['web', 'guest:admin'])->group(function () {
    Route::get('/admin/login', [AdminLoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'login']);
});

// Protected Admin Routes
Route::middleware(['web', 'auth:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

    Route::get('/heartbeat', function () {
        return response()->json(['status' => 'active']);
    })->name('heartbeat');

    Route::post('craftsmen/{craftsman}/auto-assign', [AdminCraftsmanController::class, 'autoAssign'])->name('craftsmen.auto-assign');
    Route::resource('craftsmen', AdminCraftsmanController::class);

    // Craftsman Images routes
    Route::get('craftsman-images', [CraftsmanImageController::class, 'index'])->name('craftsman_images.index');
    Route::get('craftsman-images/{craftsman}', [CraftsmanImageController::class, 'show'])->name('craftsman_images.show');

    // Custom static endpoints before dynamic or resource routes
    Route::get('design-codes/unassigned', [AdminDesignCodeController::class, 'unassigned'])->name('design_codes.unassigned');
    Route::resource('design-codes', AdminDesignCodeController::class)->except(['create', 'store', 'show'])->names('design_codes');

    // Import Routes MUST be placed before work-orders/{workOrder} parameters
    Route::get('work-orders/import', [AdminWorkOrderController::class, 'importForm'])->name('work_orders.import.form');
    Route::post('work-orders/import', [AdminWorkOrderController::class, 'import'])->name('work_orders.import');

    Route::post('work-orders/bulk-allocate', [AdminWorkOrderController::class, 'bulkAllocate'])->name('work_orders.bulk-allocate');
    Route::post('work-orders/bulk-reject', [AdminWorkOrderController::class, 'bulkReject'])->name('work_orders.bulk-reject');
    Route::post('work-orders/bulk-complete', [AdminWorkOrderController::class, 'bulkComplete'])->name('work_orders.bulk-complete');
    Route::post('work-orders/bulk-print', [AdminWorkOrderController::class, 'bulkPrint'])->name('work_orders.bulk-print');
    Route::match(['get', 'post'], 'work-orders/export', [AdminWorkOrderController::class, 'export'])->name('work_orders.export');
    Route::post('work-orders/bulk-export', [AdminWorkOrderController::class, 'export'])->name('work_orders.bulk-export');
    Route::get('work-orders/craftsman-all', [AdminWorkOrderController::class, 'craftsmanAll'])->name('work_orders.craftsman-all');
    Route::get('work-orders/craftsman-all/export', [AdminWorkOrderController::class, 'craftsmanAllExport'])->name('work_orders.craftsman-all.export');
    Route::get('work-orders/craftsman-all/print', [AdminWorkOrderController::class, 'craftsmanAllPrint'])->name('work_orders.craftsman-all.print');

    // Explicit craftsman resource routes
    Route::get('work-orders/{workOrder}/print', [AdminWorkOrderController::class, 'print'])->name('work_orders.print');
    Route::get('work-orders/{workOrder}/image', [\App\Http\Controllers\Api\WorkOrderController::class, 'serveImage'])->name('work_orders.image');
    Route::post('work-orders/{workOrder}/allocate', [AdminWorkOrderController::class, 'allocate'])->name('work_orders.allocate');
    Route::post('work-orders/{workOrder}/reallocate', [AdminWorkOrderController::class, 'reallocate'])->name('work_orders.reallocate');
    Route::post('work-orders/{workOrder}/reject', [AdminWorkOrderController::class, 'reject'])->name('work_orders.reject');
    Route::post('work-orders/{workOrder}/undo', [AdminWorkOrderController::class, 'undoAllocation'])->name('work_orders.undo');
    Route::post('work-orders/{workOrder}/return', [AdminWorkOrderController::class, 'returnOrder'])->name('work_orders.return');
    Route::post('work-orders/{workOrder}/approve', [AdminWorkOrderController::class, 'approve'])->name('work_orders.approve');
    Route::post('work-orders/{workOrder}/update-quantity', [AdminWorkOrderController::class, 'updateQuantity'])->name('work_orders.update-quantity');
    Route::post('work-orders/{workOrder}/undo-completion', [AdminWorkOrderController::class, 'undoCompletion'])->name('work_orders.undo-completion');

    Route::resource('work-orders', AdminWorkOrderController::class)->names('work_orders');

    Route::resource('orders', OrderController::class);
    Route::post('orders/bulk-allocate', [OrderController::class, 'bulkAllocate'])->name('orders.bulk-allocate');
    Route::post('orders/bulk-approve', [OrderController::class, 'bulkApprove'])->name('orders.bulk-approve');
    Route::post('orders/{order}/allocate', [OrderController::class, 'allocate'])->name('orders.allocate');
    Route::post('orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
    Route::patch('orders/{order}/force-complete', [OrderController::class, 'forceComplete'])->name('orders.force-complete');
});

/*
|--------------------------------------------------------------------------
| Craftsman Portal Routes
|--------------------------------------------------------------------------
*/
// Guest Craftsman Routes
Route::prefix('craftsman')->name('craftsman.')->middleware(['web', 'guest:craftsman'])->group(function () {
    Route::get('login', [CraftsmanLoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [CraftsmanLoginController::class, 'login']);
});

// Authenticated Craftsman Routes
Route::prefix('craftsman')->name('craftsman.')->middleware(['web', 'auth:craftsman'])->group(function () {
    Route::get('dashboard', [CraftsmanDashboardController::class, 'index'])->name('dashboard');
    Route::post('logout', [CraftsmanLoginController::class, 'logout'])->name('logout');

    Route::get('work-orders', [CraftsmanWorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('work-orders/{workOrder}', [CraftsmanWorkOrderController::class, 'show'])->name('work-orders.show');
    Route::get('work-orders/{workOrder}/print', [CraftsmanWorkOrderController::class, 'print'])->name('work-orders.print');
    Route::get('work-orders/{workOrder}/image', [\App\Http\Controllers\Api\WorkOrderController::class, 'serveImage'])->name('work-orders.image');
    Route::post('work-orders/{workOrder}/accept', [CraftsmanWorkOrderController::class, 'accept'])->name('work-orders.accept');
    Route::post('work-orders/{workOrder}/reject', [CraftsmanWorkOrderController::class, 'reject'])->name('work-orders.reject');
    Route::post('work-orders/{workOrder}/submit', [CraftsmanWorkOrderController::class, 'submitForApproval'])->name('work-orders.submit');
    Route::post('work-orders/bulk-print', [CraftsmanWorkOrderController::class, 'bulkPrint'])->name('work-orders.bulk-print');
    Route::post('work-orders/bulk-accept', [CraftsmanWorkOrderController::class, 'bulkAccept'])->name('work-orders.bulk-accept');
    Route::post('work-orders/bulk-reject', [CraftsmanWorkOrderController::class, 'bulkReject'])->name('work-orders.bulk-reject');
    Route::post('work-orders/bulk-submit', [CraftsmanWorkOrderController::class, 'bulkSubmit'])->name('work-orders.bulk-submit');

    Route::get('orders', [CraftsmanOrderController::class, 'index'])->name('orders.index');
    Route::post('orders/bulk-accept', [CraftsmanOrderController::class, 'bulkAccept'])->name('orders.bulk-accept');
    Route::post('orders/bulk-complete', [CraftsmanOrderController::class, 'bulkComplete'])->name('orders.bulk-complete');
    Route::post('orders/bulk-reject', [CraftsmanOrderController::class, 'bulkReject'])->name('orders.bulk-reject');
    Route::get('orders/{order}', [CraftsmanOrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/submit', [CraftsmanOrderController::class, 'submitForApproval'])->name('orders.submit');
    Route::patch('orders/{order}/status', [CraftsmanOrderController::class, 'updateStatus'])->name('orders.update-status');
});
