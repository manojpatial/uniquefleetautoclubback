<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* Protected Routes */

Route::post('test', function (Request $req) {
    return $req->user();
});


#profile
Route::prefix('profile')->group(function () {
    Route::post('change-password', 'AuthController@ChangePassword');
});

#authrization

Route::group(['prefix' => 'authorization'], function () {
    Route::get('permission-list', 'AuthorizationController@Permissions')->middleware('allow:permission');
    Route::get('role-list', 'AuthorizationController@Roles')->middleware('allow:roles');
    Route::post('update-role-permission', 'AuthorizationController@UpdateRolePermission')->middleware('allow:update-role-permission');
    Route::post('create-role', 'AuthorizationController@CreateRole')->middleware('allow:create-role');
    Route::post('update-role', 'AuthorizationController@UpdateRole')->middleware('allow:update-role');
    Route::post('assign-permissions', 'AuthorizationController@AssignPermissions');
    //->middleware('allow:assign-permissions');
    Route::post('add-user-roles', 'AuthorizationController@AddUserRoles')->middleware('allow:add-user-roles');
    Route::post('delete-role', 'AuthorizationController@DeleteRole')->middleware('allow:delete-user-roles');
});

#user
Route::group(['prefix' => 'users'], function () {
    Route::get('list', 'UserController@List')->middleware('allow:user-list');
    Route::post('add', 'UserController@Add')->middleware('allow:add-user');
    Route::post('detail', 'UserController@Detail')->middleware('allow:user-detail');
    Route::post('update', 'UserController@Update')->middleware('allow:update-user');
    // Route::post('users-update', 'UserController@webUsersUpdate')->middleware('allow:update-web-user');
    Route::post('delete', 'UserController@Delete')->middleware('allow:delete-user');
    // Route::get('admin-list', 'UserController@AdminList')->middleware('allow:user-list');
    // Route::get('member-list', 'UserController@LogisticsList')->middleware('allow:user-list');
    // Route::get('seller-list', 'UserController@BuyerList')->middleware('allow:user-list');
    Route::post('activate', 'UserController@Activate')->middleware('allow:activate-user');
    Route::post('deactivate', 'UserController@Deactivate')->middleware('allow:deactivate-user');
});

#statics 
Route::group(['prefix' => 'statistics'], function () {
    Route::get('detail', 'UserController@getStatistics');
});

#sub-admin user 
Route::group(['prefix' => 'sub-admin'], function () {
    Route::get('list', 'SubAdminController@List');
    Route::post('add', 'SubAdminController@Add');
    Route::post('detail', 'SubAdminController@Detail');
    Route::post('update', 'SubAdminController@Update');
    Route::post('delete', 'SubAdminController@Delete');
    Route::post('activate', 'SubAdminController@Activate');
    Route::post('deactivate', 'SubAdminController@Deactivate');
});
