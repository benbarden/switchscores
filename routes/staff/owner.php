<?php

use Illuminate\Support\Facades\Route;

// *************** Staff: DATA QUALITY *************** //
Route::group(['middleware' => ['auth.admin:admin']], function() {

    Route::get('/staff/data-quality/dashboard', 'Staff\DataQuality\DashboardController@show')->name('staff.data-quality.dashboard');

});

// *************** Staff: Admin-only (owner) *************** //
Route::group(['middleware' => ['auth.admin:admin']], function() {

    // Users
    Route::get('/owner/user/list', 'Owner\UserController@showList')->name('owner.user.list');
    Route::get('/owner/user/view/{userId}', 'Owner\UserController@showUser')->name('owner.user.view');
    Route::match(['get', 'post'], '/owner/user/edit/{userId}', 'Owner\UserController@editUser')->name('owner.user.edit');
    Route::match(['get', 'post'], '/owner/user/delete/{userId}', 'Owner\UserController@deleteUser')->name('owner.user.delete');

    // Audit
    Route::get('/owner/activity-log', 'Owner\ActivityLogController@show')->name('owner.activityLog');

    // Audit
    Route::get('/owner/audit/index', 'Owner\AuditController@index')->name('owner.audit.index');
    Route::get('/owner/audit/{reportName}', 'Owner\AuditController@showReport')->name('owner.audit.report');

});
