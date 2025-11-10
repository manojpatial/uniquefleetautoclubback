<?php

use Illuminate\Http\Request;
use App\Helpers\Response as R;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use App\Events\MessageEvent;

use Laravel\Socialite\Facades\Socialite;

Route::get('/auth/{provider}/redirect', 'AuthProviderController@redirect');

Route::get('/auth/{provider}/callback', 'AuthProviderController@callback');

#stripe --test--- start

Route::get('connect-account', 'BankDetailController@ConnectAccount');

Route::get('ap', 'BankDetailController@AcceptPolicy');

Route::get('po', 'BankDetailController@Payout');
Route::get('add-bank', 'BankDetailController@AddStripeBank');

Route::get('aggree', 'BankDetailController@Agree');
Route::any('success-back/{acc}', 'BankDetailController@SuccessBack');
Route::any('failed-back/{acc}', 'BankDetailController@FailedBack');
Route::get('send', 'BankDetailController@SendFundToAccount');

#stripe---test end

Route::get('test', function () {
    // event(new TestEvent('hii haii'));
    return 'test Shahidokkkk';
});
Route::get('gitWebHook', function (Request $request) {
    // event(new TestEvent('hii haii'));
    Log::info($request);
    return R::Success('okk');
});

Route::post('/broadcasting/auth', function (Request $request) {
    return Broadcast::auth($request);
});

Route::get('private-policy', function () {
    return true;
});

Route::post('/stripe/webhook', 'StripeWebhookController@All');


Route::get('bank/delete', 'BankDetailController@Delete');


// Route::post('admin/login', 'AuthController@AdminLogin');
Route::post('login', 'AuthController@Login');
Route::post('logout', 'AuthController@Logout');
Route::post('register', 'RegistrationController@Register');
Route::post('member-register', 'RegistrationController@MemberRegister');
Route::post('set-user-password', 'AuthController@SetUserPassword');
Route::post('reset-password', 'AuthController@ResetPassword');
Route::post('forgot-password', 'AuthController@ForgotPassword');

Route::post('verify-email', 'AuthController@VerifyEmail');
Route::post('verify-code', 'AuthController@VerifyCode');
Route::post('resend-code', 'AuthController@ResendCode');
Route::post('resend-reset-code', 'AuthController@ResendResetCode');
Route::post('verify-reset-code', 'AuthController@VerifyResetCode');



/* Default URL */
Route::any('/', function () {
    return view('welcome');
});

Route::prefix('stripe')->group(function () {
    Route::get('success/{sId}', 'StripePaymentController@PaymentSuccess');
    Route::get('cancel/{sId}', 'StripePaymentController@CancelPayment');
});


#facility
Route::group(['prefix' => 'user'], function () {
    Route::get('download/{id}', 'UserController@DownloadImage');
});



#facility
Route::group(['prefix' => 'service-station'], function () {
    Route::get('list', 'ServiceStationController@PublicList');
    Route::get('download/logo/{id}', 'ServiceStationController@DownloadImage');
});

#plan
Route::group(['prefix' => 'plan'], function () {
    Route::get('list', 'SubscriptionPlanController@PublicList');
    Route::get('detail', 'SubscriptionPlanController@Detail');
});

#contactUs
Route::group(['prefix' => 'contact-us'], function () {
    Route::post('add', 'ContactUsController@Add');
});

#informational pages
Route::group(['prefix' => 'page'], function () {
    Route::post('detail', 'InformationalPageController@Detail');
    Route::get('list', 'InformationalPageController@PublicList');
});

#News
Route::group(['prefix' => 'news'], function () {
    Route::get('list', 'NewsController@PublicList');
    Route::get('pinned', 'NewsController@PinnedNews');
});

#state
Route::group(['prefix' => 'state'], function () {
    Route::get('list', 'StateController@PublicList');
});

#about us page
Route::group(['prefix' => 'about-us'], function () {
    Route::get('detail', 'AboutUsController@Detail');
});

#testimonial
Route::group(['prefix' => 'testimonial'], function () {
    Route::get('detail', 'TestimonialController@Detail');
    Route::get('list', 'TestimonialController@List');
    Route::get('download/image/{id}', 'TestimonialController@DownloadImage');
    Route::post('add', 'TestimonialController@AddByUser');
});

#settings
Route::group(['prefix' => 'settings'], function () {
    Route::get('detail', 'SettingController@Detail');
});
