<?php

use Illuminate\Support\Facades\Route;
use Webkul\CustomerDatabase\Http\Controllers\CustomerController;

Route::controller(CustomerController::class)->prefix('customer-database')->group(function () {
    Route::get('', 'index')->name('admin.customer_database.index');

    Route::get('search', 'search')->name('admin.customer_database.search');

    Route::post('', 'store')->name('admin.customer_database.store');

    Route::get('edit/{id}', 'edit')->name('admin.customer_database.edit');

    Route::put('edit/{id}', 'update')->name('admin.customer_database.update');

    Route::get('download-sample', 'downloadSample')->name('admin.customer_database.download_sample');

    Route::post('import', 'import')->name('admin.customer_database.import');

    Route::post('mass-destroy', 'massDestroy')->name('admin.customer_database.mass_delete');

    Route::delete('{id}', 'destroy')->name('admin.customer_database.delete');
});
