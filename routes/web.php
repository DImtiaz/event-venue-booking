<?php

use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\BookingQuoteController;
use App\Http\Controllers\Bookings\BookingStatusController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\CustomerLookupController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('bookings/quote', BookingQuoteController::class)->name('bookings.quote');
    Route::resource('bookings', BookingController::class);
    Route::post('bookings/{booking}/confirm', [BookingStatusController::class, 'confirm'])->name('bookings.confirm');
    Route::post('bookings/{booking}/complete', [BookingStatusController::class, 'complete'])->name('bookings.complete');
    Route::post('bookings/{booking}/cancel', [BookingStatusController::class, 'cancel'])->name('bookings.cancel');

    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');

    Route::get('customers/lookup', CustomerLookupController::class)->name('customers.lookup');
    Route::resource('customers', CustomerController::class);
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
