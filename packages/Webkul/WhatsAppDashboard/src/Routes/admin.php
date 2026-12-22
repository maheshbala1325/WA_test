<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsAppDashboard\Http\Controllers\DashboardController;

Route::controller(DashboardController::class)->prefix('whatsapp-dashboard')->group(function () {
    Route::get('', 'index')->name('admin.whatsapp_dashboard.index');

    Route::get('stats', 'stats')->name('admin.whatsapp_dashboard.stats');

    Route::get('kpi-details', 'kpiDetails')->name('admin.whatsapp_dashboard.kpi_details');
});
