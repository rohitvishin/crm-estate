<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentSchemeController;
use App\Http\Controllers\ProjectContextController;
use App\Http\Controllers\ProjectManagementController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WalkInController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();
    foreach ([
        'dashboard.view' => 'dashboard',
        'projects.view' => 'projects.index',
        'inventory.view' => 'inventory.index',
        'bookings.view' => 'bookings.index',
        'bookings.create' => 'bookings.create',
        'payments.view' => 'payments.index',
        'walk-ins.view' => 'walk-ins.index',
        'payment-schemes.view' => 'payment-schemes.index',
        'users.manage' => 'users.index',
    ] as $permission => $route) {
        if ($user->hasPermission($permission)) {
            return redirect()->route($route);
        }
    }

    abort(403);
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/project-context', [ProjectContextController::class, 'update'])->name('projects.switch');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::get('/payments', [PaymentController::class, 'index'])
        ->middleware('permission:payments.view')
        ->name('payments.index');
    Route::get('/payments/export', [PaymentController::class, 'export'])
        ->middleware('permission:payments.view')
        ->name('payments.export');

    Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->middleware('permission:users.manage')->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->middleware('permission:users.manage')->whereNumber('user')->name('users.update');
    Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->middleware('permission:users.manage')->whereNumber('user')->name('users.status');

    Route::get('/walk-ins', [WalkInController::class, 'index'])->name('walk-ins.index');
    Route::get('/walk-ins/export', [WalkInController::class, 'export'])->name('walk-ins.export');
    Route::get('/walk-ins/create', [WalkInController::class, 'create'])->name('walk-ins.create');
    Route::post('/walk-ins', [WalkInController::class, 'store'])->name('walk-ins.store');
    Route::get('/walk-ins/{walkIn}/edit', [WalkInController::class, 'edit'])->whereNumber('walkIn')->name('walk-ins.edit');
    Route::get('/walk-ins/{walkIn}', [WalkInController::class, 'show'])->whereNumber('walkIn')->name('walk-ins.show');
    Route::put('/walk-ins/{walkIn}', [WalkInController::class, 'update'])->whereNumber('walkIn')->name('walk-ins.update');
    Route::delete('/walk-ins/{walkIn}', [WalkInController::class, 'destroy'])->whereNumber('walkIn')->name('walk-ins.destroy');
    Route::post('/walk-ins/{walkIn}/convert', [WalkInController::class, 'convert'])->whereNumber('walkIn')->name('walk-ins.convert');

    Route::get('/payment-schemes', [PaymentSchemeController::class, 'index'])->middleware('permission:payment-schemes.view')->name('payment-schemes.index');
    Route::post('/payment-schemes', [PaymentSchemeController::class, 'store'])->middleware('permission:payment-schemes.manage')->name('payment-schemes.store');
    Route::put('/payment-schemes/{scheme}', [PaymentSchemeController::class, 'update'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.update');
    Route::patch('/payment-schemes/{scheme}/default', [PaymentSchemeController::class, 'toggleDefault'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.default');
    Route::patch('/payment-schemes/{scheme}/status', [PaymentSchemeController::class, 'updateStatus'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.status');

    Route::get('/bookings', [BookingController::class, 'index'])->middleware('permission:bookings.view')->name('bookings.index');
    Route::get('/bookings/export', [BookingController::class, 'export'])->middleware('permission:bookings.view')->name('bookings.export');
    Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->middleware('permission:bookings.view')->whereNumber('booking')->name('bookings.show');
    Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.edit');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.update');
    Route::get('/bookings/{booking}/record-payment', [BookingController::class, 'recordPayment'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.record-payment');
    Route::post('/bookings/{booking}/payments', [BookingController::class, 'storePayment'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.payments.store');
    Route::get('/bookings/{booking}/create-demand', [BookingController::class, 'createDemand'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.create-demand');
    Route::post('/bookings/{booking}/demands', [BookingController::class, 'storeDemand'])->middleware('permission:bookings.create')->whereNumber('booking')->name('bookings.demands.store');
    Route::post('/bookings/{booking}/notes', [BookingController::class, 'storeNote'])->middleware('permission:bookings.view')->whereNumber('booking')->name('bookings.notes.store');
    Route::get('/documents/customer/{document}', [BookingController::class, 'document'])->middleware('permission:customer-documents.view-sensitive')->name('customer-documents.download');

    Route::get('/inventory', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.index');
    Route::get('/inventory/export', [InventoryController::class, 'export'])->middleware('permission:inventory.view')->name('inventory.export');
    Route::post('/inventory', [InventoryController::class, 'store'])->middleware('permission:inventory.manage')->name('inventory.store');

    Route::get('/projects', [ProjectManagementController::class, 'index'])->middleware('permission:projects.view')->name('projects.index');
    Route::get('/projects/create', [ProjectManagementController::class, 'create'])->middleware('permission:projects.create')->name('projects.create');
    Route::post('/projects', [ProjectManagementController::class, 'store'])->middleware('permission:projects.create')->name('projects.store');
    Route::get('/projects/{project}/edit', [ProjectManagementController::class, 'edit'])->middleware('permission:projects.edit')->whereNumber('project')->name('projects.edit');
    Route::put('/projects/{project}', [ProjectManagementController::class, 'update'])->middleware('permission:projects.edit')->whereNumber('project')->name('projects.update');
    Route::patch('/projects/{project}/status', [ProjectManagementController::class, 'updateStatus'])->middleware('permission:projects.deactivate')->whereNumber('project')->name('projects.status');
    Route::post('/projects/{project}/towers', [ProjectManagementController::class, 'storeTower'])->middleware('permission:projects.towers.manage')->whereNumber('project')->name('projects.towers.store');
    Route::put('/projects/{project}/towers/{tower}', [ProjectManagementController::class, 'updateTower'])->middleware('permission:projects.towers.manage')->whereNumber('project')->whereNumber('tower')->name('projects.towers.update');
    Route::post('/projects/{project}/towers/{tower}/floors', [ProjectManagementController::class, 'storeFloor'])->middleware('permission:projects.towers.manage')->whereNumber('project')->whereNumber('tower')->name('projects.floors.store');
    Route::put('/projects/{project}/towers/{tower}/floors/{floor}', [ProjectManagementController::class, 'updateFloor'])->middleware('permission:projects.towers.manage')->whereNumber('project')->whereNumber('tower')->whereNumber('floor')->name('projects.floors.update');
    Route::post('/projects/{project}/unit-types', [ProjectManagementController::class, 'storeUnitType'])->middleware('permission:projects.unit-types.manage')->whereNumber('project')->name('projects.unit-types.store');
    Route::put('/projects/{project}/unit-types/{unitType}', [ProjectManagementController::class, 'updateUnitType'])->middleware('permission:projects.unit-types.manage')->whereNumber('project')->whereNumber('unitType')->name('projects.unit-types.update');
    Route::post('/projects/{project}/inventory', [InventoryController::class, 'store'])->middleware('permission:inventory.manage')->whereNumber('project')->name('projects.inventory.store');
    Route::put('/projects/{project}/inventory/{unit}', [InventoryController::class, 'update'])->middleware('permission:inventory.manage')->whereNumber('project')->whereNumber('unit')->name('projects.inventory.update');
    Route::post('/projects/{project}/documents', [ProjectManagementController::class, 'storeDocument'])->middleware('permission:projects.documents.manage')->whereNumber('project')->name('projects.documents.store');
    Route::get('/projects/{project}/documents/{document}', [ProjectManagementController::class, 'downloadDocument'])->whereNumber('project')->whereNumber('document')->name('projects.documents.download');
    Route::patch('/projects/{project}/documents/{document}/archive', [ProjectManagementController::class, 'archiveDocument'])->middleware('permission:projects.documents.manage')->whereNumber('project')->whereNumber('document')->name('projects.documents.archive');
    Route::get('/projects/{project}/cover', [ProjectManagementController::class, 'downloadCover'])->middleware('permission:projects.view')->whereNumber('project')->name('projects.cover.download');
    Route::get('/projects/{project}', [ProjectManagementController::class, 'show'])->middleware('permission:projects.view')->whereNumber('project')->name('projects.show');
});

Route::middleware('auth')->prefix('api')->group(function () {
    Route::prefix('dashboard')->middleware('permission:dashboard.view')->name('api.dashboard.')->group(function () {
        Route::get('/overview', [DashboardController::class, 'overview'])->name('overview');
        Route::get('/monthly-conversions', [DashboardController::class, 'monthlyConversions'])->name('monthly-conversions');
        Route::get('/walk-ins', [DashboardController::class, 'walkIns'])->name('walk-ins');
        Route::get('/units-sold', [DashboardController::class, 'unitsSold'])->name('units-sold');
        Route::get('/conversion-breakdown', [DashboardController::class, 'conversionBreakdown'])->name('conversion-breakdown');
        Route::get('/unit-breakdown', [DashboardController::class, 'unitBreakdown'])->name('unit-breakdown');
    });

    Route::get('/walk-ins', [WalkInController::class, 'index'])->name('api.walk-ins.index');
    Route::post('/walk-ins', [WalkInController::class, 'store'])->name('api.walk-ins.store');
    Route::get('/walk-ins/{walkIn}', [WalkInController::class, 'show'])->whereNumber('walkIn')->name('api.walk-ins.show');
    Route::put('/walk-ins/{walkIn}', [WalkInController::class, 'update'])->whereNumber('walkIn')->name('api.walk-ins.update');
    Route::delete('/walk-ins/{walkIn}', [WalkInController::class, 'destroy'])->whereNumber('walkIn')->name('api.walk-ins.destroy');
    Route::post('/walk-ins/{walkIn}/convert', [WalkInController::class, 'convert'])->whereNumber('walkIn')->name('api.walk-ins.convert');
    Route::get('/walk-ins/check-phone', [WalkInController::class, 'checkPhone']);
    Route::get('/walk-ins/projects/{project}/towers', [WalkInController::class, 'towersByProject'])->whereNumber('project');
    Route::get('/walk-ins/towers/{tower}/units', [WalkInController::class, 'unitsByTower'])->whereNumber('tower');

    Route::get('/projects', [BookingController::class, 'projects'])->middleware('permission:projects.view');
    Route::get('/projects/{project}/available-units', [BookingController::class, 'availableUnits'])->middleware('permission:inventory.view');
    Route::get('/units/{unit}', [BookingController::class, 'unit'])->middleware('permission:inventory.view');
    Route::get('/payment-schemes', [BookingController::class, 'paymentSchemes'])->middleware('permission:payment-schemes.view');
    Route::get('/payment-schemes/{scheme}/milestones', [BookingController::class, 'schemeMilestones'])->middleware('permission:payment-schemes.view');
    Route::get('/channel-partners', [BookingController::class, 'channelPartners'])->middleware('permission:bookings.create');
    Route::post('/customers/verify-pan', [BookingController::class, 'verifyPan'])->middleware(['permission:bookings.create', 'throttle:10,1']);
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('permission:bookings.create')->name('api.bookings.store');
    Route::get('/bookings/{booking}/eligible-demands', [BookingController::class, 'eligibleDemands'])->middleware('permission:bookings.create')->whereNumber('booking');
    Route::get('/bookings/{booking}/demand-preview', [BookingController::class, 'demandPreview'])->middleware('permission:bookings.create')->whereNumber('booking');
});
