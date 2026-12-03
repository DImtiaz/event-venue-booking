<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\HallController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SmsLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VenueSettingsController;
use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

/* Owner-only screens. Every route here passes the `admin` gate. */
Route::middleware(['auth', 'verified', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('halls', HallController::class)->except('show');
        Route::resource('packages', PackageController::class)->except('show');
        Route::resource('addons', AddonController::class)->except('show');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::get('sms-logs', [SmsLogController::class, 'index'])->name('sms-logs.index');
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

        Route::get('settings', [VenueSettingsController::class, 'edit'])->name('venue-settings.edit');
        Route::put('settings', [VenueSettingsController::class, 'update'])->name('venue-settings.update');
    });
