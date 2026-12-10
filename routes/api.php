<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\Api\SchemeApiController;
use Webkul\Admin\Http\Controllers\Api\VoIPWebhookController;
use Webkul\Admin\Http\Controllers\Api\WebFormApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    Route::post('leads/web-form', [WebFormApiController::class, 'store'])->name('api.leads.web_form');
    Route::get('leads/enquiries', [WebFormApiController::class, 'getEnquiries'])->name('api.leads.enquiries');
    Route::post('leads/sync-auura-schemes', [WebFormApiController::class, 'syncAuuraSchemes'])->name('api.leads.sync_auura_schemes');
    Route::post('voip/call-log', [VoIPWebhookController::class, 'logCall'])->name('api.voip.call_log');
    Route::post('schemes/sync', [SchemeApiController::class, 'sync'])->name('api.schemes.sync');
    Route::post('schemes/graphql', [SchemeApiController::class, 'graphql'])->name('api.schemes.graphql');
    Route::match(['get', 'post'], 'schemes/active-schemes', [SchemeApiController::class, 'graphql'])->name('api.schemes.active_schemes');
});
