<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* Protected Routes */

Route::post('test', function (Request $req) {
    return $req->user();
});


#profile
Route::prefix('profile')->group(function () {
    Route::post('change-password', 'AuthController@ChangePassword')->middleware('allow:change-password');
});


#sale person user 
Route::group(['prefix' => 'seller-user'], function () {
    Route::get('list', 'SalePersonController@List')->middleware('allow:seller-user-list');
    Route::post('add', 'SalePersonController@Add')->middleware('allow:add-seller-user');
    Route::post('detail', 'SalePersonController@Detail')->middleware('allow:seller-user-detail');
    Route::get('referral-history', 'SalePersonController@ReferralHistory')->middleware('allow:seller-referral-history');
    Route::get('payment-history', 'SalePersonController@SellerPaymentHistory')->middleware('allow:seller-referral-history');
    Route::get('wallet', 'SalePersonController@SellerWallet')->middleware('allow:seller-referral-history');
    Route::post('payout', 'BankDetailController@Payout')->middleware('allow:seller-referral-history');
    Route::post('update', 'SalePersonController@Update')->middleware('allow:update-seller-user');
    Route::post('delete', 'SalePersonController@Delete')->middleware('allow:delete-seller-user');
    Route::post('activate', 'SalePersonController@Activate')->middleware('allow:activate-seller-user');
    Route::post('deactivate', 'SalePersonController@Deactivate')->middleware('allow:deactivate-seller-user');
});


#member user 
Route::group(['prefix' => 'member-user'], function () {
    Route::get('list', 'MemberController@List')->middleware('allow:member-user-list');
    // Route::post('add', 'MemberController@Add')->middleware('allow:add-member-user');
    Route::post('detail', 'MemberController@Detail')->middleware('allow:member-user-detail');
    Route::post('update', 'MemberController@Update')->middleware('allow:update-member-user');
    Route::post('delete', 'MemberController@Delete')->middleware('allow:delete-member-user');
    Route::post('activate', 'MemberController@Activate')->middleware('allow:activate-member-user');
    Route::post('deactivate', 'MemberController@Deactivate')->middleware('allow:deactivate-member-user');
});


#service stations 
Route::group(['prefix' => 'service-station'], function () {
    Route::get('list', 'ServiceStationController@List')->middleware('allow:service-station-list');
    Route::post('add', 'ServiceStationController@Add')->middleware('allow:add-service-station');
    Route::post('detail', 'ServiceStationController@Detail')->middleware('allow:service-station-detail');
    Route::post('update', 'ServiceStationController@Update')->middleware('allow:update-service-station');
    Route::post('delete', 'ServiceStationController@Delete')->middleware('allow:delete-service-station');
    Route::post('activate', 'ServiceStationController@Activate')->middleware('allow:activate-service-station');
    Route::post('deactivate', 'ServiceStationController@Deactivate')->middleware('allow:deactivate-service-station');
});

#subscription plans 
Route::group(['prefix' => 'subscription-plan'], function () {
    Route::get('list', 'SubscriptionPlanController@List')->middleware('allow:subscription-plan-list');
    Route::post('add', 'SubscriptionPlanController@Add')->middleware('allow:add-subscription-plan');
    Route::post('detail', 'SubscriptionPlanController@Detail')->middleware('allow:subscription-plan-detail');
    Route::post('update', 'SubscriptionPlanController@Update')->middleware('allow:update-subscription-plan');
    Route::post('delete', 'SubscriptionPlanController@Delete')->middleware('allow:delete-subscription-plan');
    Route::post('activate', 'SubscriptionPlanController@Activate')->middleware('allow:activate-subscription-plan');
    Route::post('deactivate', 'SubscriptionPlanController@Deactivate')->middleware('allow:deactivate-subscription-plan');
});


#contactUs
Route::group(['prefix' => 'contact-us'], function () {
    Route::get('list', 'ContactUsController@List')->middleware('allow:contact-us-list');
    Route::get('registered-users-list', 'ContactUsController@registeredUserList')->middleware('allow:contact-us-user-list');
    Route::get('detail', 'ContactUsController@Detail')->middleware('allow:contact-us-detail');
});


#statics 
Route::group(['prefix' => 'statistics'], function () {
    Route::get('detail', 'UserController@getStatistics');
});

#News
Route::group(['prefix' => 'news'], function () {
    Route::get('list', 'NewsController@List')->middleware('allow:news-list');
    Route::post('add', 'NewsController@Add')->middleware('allow:add-news');
    Route::post('detail', 'NewsController@Detail')->middleware('allow:news-detail');
    Route::post('update', 'NewsController@Update')->middleware('allow:update-news');
    Route::post('delete', 'NewsController@Delete')->middleware('allow:delete-news');
    Route::post('activate', 'NewsController@Activate')->middleware('allow:activate-news');
    Route::post('deactivate', 'NewsController@Deactivate')->middleware('allow:deactivate-news');
});

#informational pages
Route::group(['prefix' => 'page'], function () {
    Route::post('add', 'InformationalPageController@Add')->middleware('allow:add-page');
    Route::post('detail', 'InformationalPageController@Detail')->middleware('allow:page-detail');
    Route::post('update', 'InformationalPageController@Update')->middleware('allow:update-page');
    Route::post('delete', 'InformationalPageController@Delete')->middleware('allow:delete-page');
    Route::get('list', 'InformationalPageController@List')->middleware('allow:page-list');
    // Route::post('activate', 'InformationalPageController@Activate')->middleware('allow:activate-country');
    // Route::post('deactivate', 'InformationalPageController@DeActivate')->middleware('allow:deactivate-country');
});
#state
Route::group(['prefix' => 'state'], function () {
    Route::get('list', 'StateController@List')->middleware('allow:state-list');
    Route::post('add', 'StateController@Add')->middleware('allow:add-state');
    Route::post('detail', 'StateController@Detail')->middleware('allow:state-detail');
    Route::post('update', 'StateController@Update')->middleware('allow:update-state');
    Route::post('delete', 'StateController@Delete')->middleware('allow:delete-state');
    Route::post('activate', 'StateController@Activate')->middleware('allow:activate-state');
    Route::post('deactivate', 'StateController@Deactivate')->middleware('allow:deactivate-state');
});

#sub-admin user 
Route::group(['prefix' => 'sub-admin'], function () {
    Route::get('list', 'SubAdminController@List')->middleware('allow:subadmin-list');
    Route::post('add', 'SubAdminController@Add')->middleware('allow:add-subadmin');
    Route::post('detail', 'SubAdminController@Detail')->middleware('allow:subadmin-detail');
    Route::post('update', 'SubAdminController@Update')->middleware('allow:update-subadmin');
    Route::post('delete', 'SubAdminController@Delete')->middleware('allow:delete-subadmin');
    Route::post('activate', 'SubAdminController@Activate')->middleware('allow:activate-subadmin');
    Route::post('deactivate', 'SubAdminController@Deactivate')->middleware('allow:deactivate-subadmin');
});

#settings
Route::group(['prefix' => 'settings'], function () {
    Route::post('add', 'SettingController@Add')->middleware('allow:add-settings');
    Route::get('detail', 'SettingController@Detail')->middleware('allow:settings-detail');
    Route::post('update', 'SettingController@Update')->middleware('allow:update-settings');
});

#sellers bank details
Route::group(['prefix' => 'bank-details'], function () {
    Route::get('list', 'BankDetailController@ListBySellerId')->middleware('allow:bank-detail-list');
});

#about us page
Route::group(['prefix' => 'about-us'], function () {
    Route::post('add', 'AboutUsController@Add')->middleware('allow:add-aboutus');
    Route::get('detail', 'AboutUsController@Detail')->middleware('allow:aboutus-detail');
    Route::post('update', 'AboutUsController@Update')->middleware('allow:update-aboutus');
});

#testimonial
Route::group(['prefix' => 'testimonial'], function () {
    Route::post('add', 'TestimonialController@Add')->middleware('allow:add-testimonial');
    Route::get('detail', 'TestimonialController@Detail')->middleware('allow:testimonial-detail');
    Route::post('update', 'TestimonialController@Update')->middleware('allow:update-testimonial');
    Route::get('list', 'TestimonialController@AdminList')->middleware('allow:testimonial-list');
    Route::post('delete', 'TestimonialController@Delete')->middleware('allow:delete-testimonial');
    Route::post('approve', 'TestimonialController@Approve')->middleware('allow:approved-testimonial');
    Route::post('reject', 'TestimonialController@Reject')->middleware('allow:rejected-testimonial');
});

#subscription 
Route::group(['prefix' => 'subscription'], function () {
    Route::get('member-list', 'SubscriptionController@MemberSubscriptionList')->middleware('allow:member-list');
    Route::post('update', 'SubscriptionController@Update')->middleware('allow:update-subscription');
});

#sellers withdrawal requests
Route::group(['prefix' => 'withdrawal-requests'], function () {
    Route::get('list', 'WithdrawalRequestController@ListBySellerId')->middleware('allow:withdrawal-requests-list');
    Route::post('detail', 'WithdrawalRequestController@Detail')->middleware('allow:withdrawal-requests-detail');
    Route::post('delete', 'WithdrawalRequestController@Delete');
    Route::post('approve', 'WithdrawalRequestController@UpdateStatusApprove')->middleware('allow:approved-withdrawal-requests');
    Route::post('reject', 'WithdrawalRequestController@UpdateStatusReject')->middleware('allow:rejected-withdrawal-requests');
});

#all users
Route::group(['prefix' => 'users'], function () {
    Route::get('list', 'UserController@usersList')->middleware('allow:user-list');
});


#sending mail
Route::group(['prefix' => 'send-mail'], function () {
    Route::post('send', 'SendMailController@sendEmail')->middleware('allow:send-email');
    //->middleware('allow:allow:send-mail');
});