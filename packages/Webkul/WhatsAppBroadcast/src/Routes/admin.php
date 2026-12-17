<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsAppBroadcast\Http\Controllers\BroadcastController;

Route::controller(BroadcastController::class)->prefix('whatsapp-broadcast')->group(function () {
    Route::get('', 'index')->name('admin.whatsapp_broadcast.index');

    Route::post('campaigns/prepare', 'prepareCampaignDraft')->name('admin.whatsapp_broadcast.campaigns.prepare');

    Route::post('campaigns', 'store')->name('admin.whatsapp_broadcast.campaigns.store');

    Route::get('campaigns/{id}/logs', 'logs')->name('admin.whatsapp_broadcast.campaigns.logs');

    Route::get('templates', 'templates')->name('admin.whatsapp_broadcast.templates.index');

    Route::post('templates/submit', 'submitTemplate')->name('admin.whatsapp_broadcast.templates.submit');

    Route::post('templates/sync', 'syncTemplates')->name('admin.whatsapp_broadcast.templates.sync');

    Route::post('templates/upload-media', 'uploadTemplateMedia')->name('admin.whatsapp_broadcast.templates.upload_media');
});
