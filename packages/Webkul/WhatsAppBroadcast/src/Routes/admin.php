<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsAppBroadcast\Http\Controllers\BroadcastController;

Route::get('whatsapp-broadcast', fn () => redirect()->route('admin.whatsapp_broadcast.index'));

Route::controller(BroadcastController::class)->prefix('customer-database/broadcast')->group(function () {
    Route::get('', 'index')->name('admin.whatsapp_broadcast.index');

    Route::get('search', 'search')->name('admin.whatsapp_broadcast.search');

    Route::post('campaigns/prepare', 'prepareCampaignDraft')->name('admin.whatsapp_broadcast.campaigns.prepare');

    Route::post('campaigns', 'store')->name('admin.whatsapp_broadcast.campaigns.store');

    Route::get('campaigns/{id}/logs', 'logs')->name('admin.whatsapp_broadcast.campaigns.logs');

    Route::get('templates', 'templates')->name('admin.whatsapp_broadcast.templates.index');

    Route::post('templates/upload-media', 'uploadTemplateMedia')->name('admin.whatsapp_broadcast.templates.upload_media');
});
