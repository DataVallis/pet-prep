<?php

use App\Http\Controllers\Admin\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// M0-16: admin second factor (outside the Filament panel; the panel's
// RequireAdminTwoFactor middleware sends superadmins here).
Route::prefix('admin/two-factor')->name('admin.two-factor.')->group(function () {
    Route::get('setup', [TwoFactorController::class, 'setupForm'])->name('setup');
    Route::post('setup', [TwoFactorController::class, 'setup'])->name('setup.store');
    Route::get('challenge', [TwoFactorController::class, 'challengeForm'])->name('challenge');
    Route::post('challenge', [TwoFactorController::class, 'challenge'])->name('challenge.store');
});
