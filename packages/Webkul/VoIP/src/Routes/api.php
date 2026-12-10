<?php

use Illuminate\Support\Facades\Route;
use Webkul\VoIP\Http\Controllers\CallLogController;

Route::prefix('voip')->name('voip.')->group(function () {
    Route::post('webhook/recording', [CallLogController::class, 'webhookRecording'])->name('webhook.recording');
});

Route::prefix('api/voip')->name('api.voip.')->group(function () {
    Route::post('webhook/recording', [CallLogController::class, 'webhookRecording'])->name('webhook.recording.api');
});
