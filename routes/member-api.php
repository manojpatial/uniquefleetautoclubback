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


#req request
Route::group(['prefix' => 'user'], function () {
    // Route::get('list', 'RegistrationRequestController@List');
    Route::post('detail', 'UserController@Detail');
});


#req request
Route::group(['prefix' => 'subscription'], function () {
    // Route::get('list', 'RegistrationRequestController@List');
    Route::post('proceed', 'SubscriptionController@processSubscription');
});

#statics 
Route::group(['prefix' => 'get-user'], function () {
    // get user on payment success
    Route::post('/user', 'UserController@getUser');
});

#member user 
Route::group(['prefix' => 'member-user'], function () {
    Route::post('update', 'MemberController@Update');
});

#cars
Route::group(['prefix' => 'car'], function () {
    Route::post('add', 'CarController@Add');
    Route::get('list', 'CarController@List');
    Route::post('totaled', 'CarController@Totaled');
    Route::post('subscibe-plan', 'CarController@subscribePlan');
});
