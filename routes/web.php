<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('bookings.create') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->middleware('permission:bookings.view')->whereNumber('booking')->name('bookings.show');
    Route::get('/documents/customer/{document}', [BookingController::class, 'document'])->middleware('permission:customer-documents.view-sensitive')->name('customer-documents.download');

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
