<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\Api\VoIPWebhookController;

Route::post('webhook/voip/call-log', [VoIPWebhookController::class, 'logCall'])->name('webhook.voip.call_log');

Route::view('privacy-policy', 'admin::privacy-policy')->name('privacy_policy');
Route::view('data-deletion', 'admin::privacy-policy')->name('data_deletion');

require __DIR__.'/super_admin.php';
