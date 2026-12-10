<?php

use Illuminate\Support\Facades\Route;
use Webkul\VoIP\Http\Controllers\CallLogController;
use Webkul\VoIP\Http\Controllers\VoIPController;

Route::prefix('voip')->name('admin.voip.')->group(function () {
    // Softphone Configuration & Lookup API
    Route::get('config', [VoIPController::class, 'getConfig'])->name('config');
    Route::get('lookup', [VoIPController::class, 'lookup'])->name('lookup');

    // Settings
    Route::get('settings', [VoIPController::class, 'settings'])->name('settings.index');
    Route::post('settings/credentials', [VoIPController::class, 'updateCredentials'])->name('settings.credentials');

    // Call Logs
    Route::get('calls', [CallLogController::class, 'index'])->name('calls.index');
    Route::post('calls/log', [CallLogController::class, 'store'])->name('calls.store');
    Route::put('calls/{id}', [CallLogController::class, 'update'])->name('calls.update');
});
