<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentSchemeController;
use App\Http\Controllers\ProjectContextController;
use App\Http\Controllers\ProjectManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('bookings.create') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/project-context', [ProjectContextController::class, 'update'])->name('projects.switch');

    Route::get('/payment-schemes', [PaymentSchemeController::class, 'index'])->middleware('permission:payment-schemes.view')->name('payment-schemes.index');
    Route::post('/payment-schemes', [PaymentSchemeController::class, 'store'])->middleware('permission:payment-schemes.manage')->name('payment-schemes.store');
    Route::put('/payment-schemes/{scheme}', [PaymentSchemeController::class, 'update'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.update');
    Route::patch('/payment-schemes/{scheme}/default', [PaymentSchemeController::class, 'toggleDefault'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.default');
    Route::patch('/payment-schemes/{scheme}/status', [PaymentSchemeController::class, 'updateStatus'])->middleware('permission:payment-schemes.manage')->whereNumber('scheme')->name('payment-schemes.status');

    Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->middleware('permission:bookings.view')->whereNumber('booking')->name('bookings.show');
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
    Route::get('/projects', [BookingController::class, 'projects'])->middleware('permission:projects.view');
    Route::get('/projects/{project}/available-units', [BookingController::class, 'availableUnits'])->middleware('permission:inventory.view');
    Route::get('/units/{unit}', [BookingController::class, 'unit'])->middleware('permission:inventory.view');
    Route::get('/payment-schemes', [BookingController::class, 'paymentSchemes'])->middleware('permission:payment-schemes.view');
    Route::get('/payment-schemes/{scheme}/milestones', [BookingController::class, 'schemeMilestones'])->middleware('permission:payment-schemes.view');
    Route::get('/channel-partners', [BookingController::class, 'channelPartners'])->middleware('permission:bookings.create');
    Route::post('/customers/verify-pan', [BookingController::class, 'verifyPan'])->middleware(['permission:bookings.create', 'throttle:10,1']);
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('permission:bookings.create')->name('api.bookings.store');
});
