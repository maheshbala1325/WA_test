<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\Lead\ActivityController;
use Webkul\Admin\Http\Controllers\Lead\EmailController;
use Webkul\Admin\Http\Controllers\Lead\LeadController;
use Webkul\Admin\Http\Controllers\Lead\QuoteController;
use Webkul\Admin\Http\Controllers\Lead\TagController;

Route::controller(LeadController::class)->prefix('leads')->group(function () {
    Route::get('', 'index')->name('admin.leads.index');

    Route::get('create', 'create')->name('admin.leads.create');

    Route::post('create', 'store')->name('admin.leads.store');

    Route::post('create-by-ai', 'createByAI')->name('admin.leads.create_by_ai');

    Route::post('import-excel', 'importExcel')->name('admin.leads.import_excel');
    Route::get('import-excel/sample', 'downloadSampleExcel')->name('admin.leads.import_excel_sample');
    Route::get('import-tracking', 'importTracking')->name('admin.leads.import_tracking');
    Route::get('import-tracking/history', 'importHistory')->name('admin.leads.import_history');
    Route::get('import-tracking/{id}', 'viewBatchLeads')->name('admin.leads.view_batch_leads');
    Route::get('import-tracking/{id}/leads', 'importBatchLeads')->name('admin.leads.import_batch_leads');
    Route::get('import-tracking/{id}/export', 'exportBatchLeads')->name('admin.leads.import_batch_export');

    Route::post('ping/{id}', 'ping')->name('admin.leads.ping');
    Route::get('active-viewers', 'activeViewers')->name('admin.leads.active_viewers');

    Route::get('view/{id}', 'view')->name('admin.leads.view');

    Route::get('edit/{id}', 'edit')->name('admin.leads.edit');

    Route::put('edit/{id}', 'update')->name('admin.leads.update');

    Route::put('attributes/edit/{id}', 'updateAttributes')->name('admin.leads.attributes.update');

    Route::put('stage/edit/{id}', 'updateStage')->name('admin.leads.stage.update');
    Route::put('pipeline/edit/{id}', 'updatePipeline')->name('admin.leads.pipeline.update');

    Route::get('search', 'search')->name('admin.leads.search');
    Route::get('search-merge-targets/{id}', 'searchMergeTargets')->name('admin.leads.search_merge_targets');
    Route::post('merge/{id}', 'merge')->name('admin.leads.merge');

    Route::delete('{id}', 'destroy')->name('admin.leads.delete');

    Route::post('mass-update', 'massUpdate')->name('admin.leads.mass_update');

    Route::post('mass-assign', 'massAssign')->name('admin.leads.mass_assign');

    Route::post('mass-destroy', 'massDestroy')->name('admin.leads.mass_delete');

    Route::get('get/{pipeline_id?}', 'get')->name('admin.leads.get');

    Route::delete('product/{lead_id}', 'removeProduct')->name('admin.leads.product.remove');

    Route::put('product/{lead_id}', 'addProduct')->name('admin.leads.product.add');

    Route::get('kanban/look-up', [LeadController::class, 'kanbanLookup'])->name('admin.leads.kanban.look_up');
    Route::put('{id}/enquiry-schemes/{enquiryId}/status', 'updateEnquirySchemeStatus')->name('admin.leads.enquiry_schemes.update_status');

    Route::controller(ActivityController::class)->prefix('{id}/activities')->group(function () {
        Route::get('', 'index')->name('admin.leads.activities.index');
    });

    Route::controller(TagController::class)->prefix('{id}/tags')->group(function () {
        Route::post('', 'attach')->name('admin.leads.tags.attach');

        Route::delete('', 'detach')->name('admin.leads.tags.detach');
    });

    Route::controller(EmailController::class)->prefix('{id}/emails')->group(function () {
        Route::post('', 'store')->name('admin.leads.emails.store');

        Route::delete('', 'detach')->name('admin.leads.emails.detach');
    });

    Route::controller(QuoteController::class)->prefix('quotes')->group(function () {
        Route::post('{quote_id}/mail', 'mail')->name('admin.leads.quotes.mail');

        Route::delete('{quote_id?}', 'delete')->name('admin.leads.quotes.delete');
    });
});
