<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\CrmNotificationController;
use Webkul\Admin\Http\Controllers\DashboardController;
use Webkul\Admin\Http\Controllers\DataGrid\SavedFilterController;
use Webkul\Admin\Http\Controllers\DataGridController;
use Webkul\Admin\Http\Controllers\LeadPresenceController;
use Webkul\Admin\Http\Controllers\TinyMCEController;
use Webkul\Admin\Http\Controllers\User\AccountController;

/**
 * CRM Notification routes.
 */
Route::controller(CrmNotificationController::class)->prefix('crm-notifications')->group(function () {
    Route::get('feed', 'feed')->name('admin.crm_notifications.feed');
    Route::post('{id}/read', 'markAsRead')->name('admin.crm_notifications.read');
    Route::post('read-all', 'markAllAsRead')->name('admin.crm_notifications.read_all');
    Route::post('clear-read', 'clearRead')->name('admin.crm_notifications.clear_read');
});

/**
 * Lead Presence & Viewer Tracking routes.
 */
Route::controller(LeadPresenceController::class)->prefix('lead-presence')->group(function () {
    Route::post('{id}/heartbeat', 'heartbeat')->name('admin.lead_presence.heartbeat');
    Route::post('{id}/leave', 'leave')->name('admin.lead_presence.leave');
    Route::get('active-viewers', 'activeViewers')->name('admin.lead_presence.active_viewers');
    Route::get('stream', 'stream')->name('admin.lead_presence.stream');
});

/**
 * Dashboard routes.
 */
Route::controller(DashboardController::class)->prefix('dashboard')->group(function () {
    Route::get('', 'index')->name('admin.dashboard.index');

    Route::get('stats', 'stats')->name('admin.dashboard.stats');

    Route::get('super-admin/stats', 'superAdminStats')->name('admin.dashboard.super_admin.stats');

    Route::get('sales-owner/stats', 'salesOwnerStats')->name('admin.dashboard.sales_owner.stats');

    Route::get('team-presence', 'teamPresence')->name('admin.dashboard.team_presence');
    Route::post('team-presence', 'updatePresence')->name('admin.dashboard.team_presence.update');

    Route::post('sales-owner/presence', 'updatePresence')->name('admin.dashboard.sales_owner.presence');
    Route::post('sales-owner/claim/{id}', 'claimLead')->name('admin.dashboard.sales_owner.claim');

    Route::get('lead-drawer/{id}', 'leadDrawerData')->name('admin.dashboard.lead_drawer');

    Route::get('reminders/due', 'dueReminders')->name('admin.dashboard.reminders.due');

    Route::post('reminders/{id}/done', 'markReminderDone')->name('admin.dashboard.reminders.done');

    Route::post('toggle-lead-complete/{id}', 'toggleLeadComplete')->name('admin.dashboard.toggle_lead_complete');
    Route::post('record-lead-activity/{id}', 'recordLeadActivity')->name('admin.dashboard.record_lead_activity');

    Route::get('pipeline-analytics', 'pipelineAnalytics')->name('admin.dashboard.pipeline_analytics');
    Route::get('pipeline-analytics/export', 'pipelineAnalyticsExport')->name('admin.dashboard.pipeline_analytics.export');
    Route::get('pipeline-leads', 'pipelineLeadsView')->name('admin.dashboard.pipeline_leads');
});

/**
 * DataGrid routes.
 */
Route::prefix('datagrid')->group(function () {
    /**
     * Saved filter routes.
     */
    Route::controller(SavedFilterController::class)->prefix('datagrid/saved-filters')->group(function () {
        Route::post('', 'store')->name('admin.datagrid.saved_filters.store');

        Route::get('', 'get')->name('admin.datagrid.saved_filters.index');

        Route::put('{id}', 'update')->name('admin.datagrid.saved_filters.update');

        Route::delete('{id}', 'destroy')->name('admin.datagrid.saved_filters.destroy');
    });

    /**
     * Lookup routes.
     */
    Route::get('datagrid/look-up', [DataGridController::class, 'lookUp'])->name('admin.datagrid.look_up');
});

/**
 * Tinymce file upload handler.
 */
Route::post('tinymce/upload', [TinyMCEController::class, 'upload'])->name('admin.tinymce.upload');

/**
 * User profile routes.
 */
Route::controller(AccountController::class)->prefix('account')->group(function () {
    Route::get('', 'edit')->name('admin.user.account.edit');

    Route::put('update', 'update')->name('admin.user.account.update');
});
