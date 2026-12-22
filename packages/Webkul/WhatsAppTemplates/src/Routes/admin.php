<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsAppTemplates\Http\Controllers\TemplateController;

Route::controller(TemplateController::class)->prefix('whatsapp-templates')->group(function () {
    Route::get('', 'index')->name('admin.whatsapp_templates.index');

    Route::get('search', 'search')->name('admin.whatsapp_templates.search');

    Route::post('ai-generate', 'aiGenerate')->name('admin.whatsapp_templates.ai_generate');

    Route::post('ai-autocomplete', 'aiAutocomplete')->name('admin.whatsapp_templates.ai_autocomplete');

    Route::post('upload-header-media', 'uploadHeaderMedia')->name('admin.whatsapp_templates.upload_header_media');

    Route::post('submit', 'submit')->name('admin.whatsapp_templates.submit');

    Route::post('sync', 'sync')->name('admin.whatsapp_templates.sync');
});
