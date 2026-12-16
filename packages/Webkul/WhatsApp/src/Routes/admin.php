<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsApp\Http\Controllers\ChatController;
use Webkul\WhatsApp\Http\Controllers\WhatsAppSettingsController;

Route::prefix('whatsapp')->group(function () {
    Route::get('', [ChatController::class, 'index'])->name('admin.whatsapp.index');

    Route::get('settings', [WhatsAppSettingsController::class, 'edit'])->name('admin.whatsapp.settings.edit');

    Route::put('settings', [WhatsAppSettingsController::class, 'update'])->name('admin.whatsapp.settings.update');

    Route::post('settings/test', [WhatsAppSettingsController::class, 'test'])->name('admin.whatsapp.settings.test');

    Route::get('messages', [ChatController::class, 'thread'])->name('admin.whatsapp.messages');

    Route::get('lead/{lead_id}/messages', [ChatController::class, 'thread'])->name('admin.whatsapp.thread');

    Route::get('media/{id}', [ChatController::class, 'media'])->name('admin.whatsapp.media');

    Route::post('send', [ChatController::class, 'send'])->name('admin.whatsapp.send');
});
