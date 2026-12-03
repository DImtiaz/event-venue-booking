<?php

use App\Http\Controllers\Bookings\BookingAgreementController;
use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\BookingQuoteController;
use App\Http\Controllers\Bookings\BookingStatusController;
use App\Http\Controllers\Bookings\InstallmentController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Calendar\EventSheetController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\CustomerLookupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Enquiries\EnquiryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Payments\PaymentController;
use App\Http\Controllers\Payments\PaymentReceiptController;
use App\Http\Controllers\Public\AvailabilityController;
use App\Http\Controllers\Public\EnquiryController as PublicEnquiryController;
use App\Http\Controllers\Public\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('halls/{hall:slug}', [SiteController::class, 'hall'])->name('halls.show');
Route::get('availability', AvailabilityController::class)->middleware('throttle:60,1')->name('availability');
Route::get('enquiry', [PublicEnquiryController::class, 'create'])->name('enquiry.create');
Route::post('enquiry', [PublicEnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiry.store');

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('bookings/quote', BookingQuoteController::class)->name('bookings.quote');
    Route::resource('bookings', BookingController::class);
    Route::post('bookings/{booking}/confirm', [BookingStatusController::class, 'confirm'])->name('bookings.confirm');
    Route::post('bookings/{booking}/complete', [BookingStatusController::class, 'complete'])->name('bookings.complete');
    Route::post('bookings/{booking}/cancel', [BookingStatusController::class, 'cancel'])->name('bookings.cancel');

    Route::put('bookings/{booking}/installments', [InstallmentController::class, 'update'])->name('bookings.installments.update');
    Route::post('bookings/{booking}/payments', [PaymentController::class, 'store'])->name('bookings.payments.store');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::get('payments/{payment}/receipt', PaymentReceiptController::class)->name('payments.receipt');

    Route::get('bookings/{booking}/agreement', BookingAgreementController::class)->name('bookings.agreement');
    Route::get('event-sheet', EventSheetController::class)->name('event-sheet');

    Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::post('enquiries/{enquiry}/convert', [EnquiryController::class, 'convert'])->name('enquiries.convert');
    Route::post('enquiries/{enquiry}/close', [EnquiryController::class, 'close'])->name('enquiries.close');
    Route::post('enquiries/{enquiry}/reopen', [EnquiryController::class, 'reopen'])->name('enquiries.reopen');

    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');

    Route::get('customers/lookup', CustomerLookupController::class)->name('customers.lookup');
    Route::resource('customers', CustomerController::class);
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
