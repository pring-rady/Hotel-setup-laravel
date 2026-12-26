<?php

use App\Http\Controllers\Backend\RoomTypeController;
use App\Http\Controllers\Backend\ServiceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['verify' => true]);

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/categories', [CategoryController::class, 'index']);

// Page Routes
Route::get('/', [PageController::class, 'index'])->name('pages.home');
Route::get('/services', [PageController::class, 'services'])->name('pages.services');
Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Backend Routes
Route::group([
    'middleware' => 'auth',
], function () {
    // Admin-only routes
    Route::middleware('role:admin')->group(function () {
        Route::resource('/backend/services', ServiceController::class);
        Route::get('/backend/contacts', [ContactController::class, 'index'])
            ->name('contacts.index');
    });

    // Admin, Owner, and Seller routes
    Route::middleware('role:admin,owner,seller')->group(function () {
        Route::get('/backend/room-types', [RoomTypeController::class, 'index'])
            ->name('room-types.index');

        Route::get('/backend/room-types/create', [RoomTypeController::class, 'create'])
            ->name('room-types.create');

        Route::post('/backend/room-types', [RoomTypeController::class, 'store'])
            ->name('room-types.store');
    });

    // Booking Routes
    Route::get('/bookings', [BookingController::class, 'index'])
        ->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])
        ->name('bookings.store');
    Route::patch('/bookings/{booking}/approve', [BookingController::class, 'approve'])
        ->name('bookings.approve');
    Route::patch('/bookings/{booking}/decline', [BookingController::class, 'decline'])
        ->name('bookings.decline');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');
});
