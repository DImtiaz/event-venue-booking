<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\HallController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\VenueSettingsController;
use Illuminate\Support\Facades\Route;

/* Owner-only screens. Every route here passes the `admin` gate. */
Route::middleware(['auth', 'verified', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('halls', HallController::class)->except('show');
        Route::resource('packages', PackageController::class)->except('show');
        Route::resource('addons', AddonController::class)->except('show');

        Route::get('settings', [VenueSettingsController::class, 'edit'])->name('venue-settings.edit');
        Route::put('settings', [VenueSettingsController::class, 'update'])->name('venue-settings.update');
    });
