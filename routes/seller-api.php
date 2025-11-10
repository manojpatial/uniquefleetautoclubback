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

#dashboard
Route::group(['prefix' => 'dashboard'], function () {
    Route::get('detail', 'SalePersonController@DashboardDetail');
});

#history
Route::group(['prefix' => 'history'], function () {
    Route::get('referral', 'SalePersonController@SellerReferralHistory');
    Route::get('payment', 'SalePersonController@PaymentReferralHistory');
});
#statics 
Route::group(['prefix' => 'statistics'], function () {
    Route::get('detail', 'UserController@getStatistics');
});

#seller deatil
Route::group(['prefix' => 'user'], function () {
    Route::post('detail', 'UserController@Detail');
});

#sale person user 
Route::group(['prefix' => 'seller-user'], function () {
    Route::post('update', 'SalePersonController@Update');
    Route::post('detail', 'SalePersonController@Detail');
});

#sellers bank details
Route::group(['prefix' => 'bank-details'], function () {
    Route::post('add', 'BankDetailController@Add');
    Route::get('detail', 'BankDetailController@Detail');
    Route::post('delete', 'BankDetailController@Delete');
    Route::get('list', 'BankDetailController@List');
    Route::post('update-status', 'BankDetailController@UpdateStatus');
});

#sellers bank details
Route::group(['prefix' => 'withdrawal-requests'], function () {
    Route::post('add', 'WithdrawalRequestController@Add');
    Route::post('detail', 'WithdrawalRequestController@Detail');
    Route::post('delete', 'WithdrawalRequestController@Delete');
    Route::get('list', 'WithdrawalRequestController@List');
});

