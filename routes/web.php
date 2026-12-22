<?php

use Illuminate\Support\Facades\Route;

Route::view('privacy-policy', 'admin::privacy-policy')->name('privacy_policy');
Route::view('data-deletion', 'admin::privacy-policy')->name('data_deletion');

require __DIR__.'/super_admin.php';
