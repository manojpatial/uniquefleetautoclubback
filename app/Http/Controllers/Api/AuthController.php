<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, DB, Gate, File, Mail, Hash, Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use \App\Models\User;
use \App\Models\Customer;
use \App\Models\CustomerWallet;
use \App\Models\EmailVerification;
use \App\Models\PasswordVerification;
use \App\Models\NewUserCodeVerification;
use App\Mail\AccountVerificationEmail;
use App\Mail\NewUserCodeVerifications;
use App\Mail\PasswordVerificationEmail;
use App\Mail\AuthCodeVerificationEmail;
use App\Mail\ChangePasswordEmail;
use App\Mail\SignupWelcomeEmail;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
    }

    public function TestFunction()
    {
        return Auth::user();
    }

    public function Login()
    {
        $v = Validator::make($this->request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::where('email', $this->request->email)

            ->first();

        if (!$user || !Hash::check($this->request->password, $user->password)) {
            return R::SimpleError(__('The provided credentials are incorrect.'));
        }

        $token = $user->createToken('web')->plainTextToken;

        // $userData = User::with('UserPermissions.Permission', 'UserRoles.Role.permissions', 'permissions', 'Subscription')
        //     ->where('email', $this->request->email)
        //     ->first();

        $userData = User::with(['UserPermissions.Permission', 'UserRoles.Role.permissions', 'permissions', 'Subscription' => function ($query) {
            $query->where('status', 'active');
        }])
            ->where('email', $this->request->email)
            ->first();

        if ($userData->emailVerifiedAt == null) {
            return R::SimpleError(__('Please verifiy your email first'));
        }

        $userData['token'] = $token;

        return R::Success(__('Login Successful'), $userData);
    }


    public function NewLogin()
    {
        $v = Validator::make($this->request->all(), [
            'email' => 'required|email',
            'password' => 'required',
            'userType' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::where('email', $this->request->email)
            ->where('userType', $this->request->userType)
            ->first();


        if (!$user || !Hash::check($this->request->password, $user->password)) {
            return R::SimpleError(__('The provided credentials are incorrect.'));
        }


        if ($user->twoFactorAuthentication == 1) {
            $this->SendLoginCode($user);

            return R::Success('code send', 'otp');
        }

        $token = $user->createToken('web')->plainTextToken;

        $userData = User::with('UserPermissions.Permission', 'UserRoles.Role.permissions', 'permissions')
            ->where('email', $this->request->email)
            ->where('userType', $this->request->userType)
            ->first();

        if ($userData->emailVerifiedAt == null) {
            return R::SimpleError(__('Please verifiy your email first'));
        }

        $userData['token'] = $token;

        return R::Success(__('Login Successful'), $userData);
    }

    public function PreLogin()
    {
        $v = Validator::make($this->request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::where('email', $this->request->email)

            ->first();

        if (!$user || !Hash::check($this->request->password, $user->password)) {
            return R::SimpleError(__('The provided credentials are incorrect.'));
        }


        $list = User::where('email', $this->request->email)
            ->pluck('userType');

        return R::Success('user List', $list);
    }

    public function Logout()
    {
        if (Auth::check() && !empty(Auth::user()->currentAccessToken())) {
            Auth::user()->currentAccessToken()->delete();
        }
    }

    public function VerifyEmail()
    {
        $v = Validator::make($this->request->all(), [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $code = $this->request->code;

        $verify = EmailVerification::where('code', $code)
            ->where('expiryTime', '>', Carbon::now())
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('The verification code has expired.'));
        }

        $user = User::find($verify->userId);
        $wallet_data = [];

        DB::beginTransaction();

        try {

            EmailVerification::where('userId', $verify->userId)
                ->delete();

            if ($user->userType == "Guest") {
                $user->update([
                    'emailVerifiedAt' => Carbon::now(),
                    'userType' => 'Buyer',
                    'isGuest' => 0,
                ]);
            } else {

                $user->update([
                    'emailVerifiedAt' => Carbon::now()
                ]);
            }

            $token = $user->createToken('web')->plainTextToken;

            $data = User::find($user->id);

            // $wallet_data = [
            //     'customerId' => $verify->userId,
            //     'points' => 1000
            // ];

            // Mail::to($data->email)
            //     ->queue(new SignupWelcomeEmail('Welcome to BeesBuzz', $data));

            // $Id = CustomerWallet::insertGetId($wallet_data);

            DB::commit();
            $data['token'] = $token;

            return R::Success(__('Code Verified'), $data);
        } catch (\Exception $e) {
            return $e;
            DB::rollback();
            return R::SimpleError(__('Please try again'));
        }
    }

    public function ResendCode()
    {
        $v = Validator::make($this->request->all(), [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $code = $this->request->code;
        $verify = EmailVerification::where('code', $code)
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Invalid verification code'));
        }

        DB::beginTransaction();

        try {

            EmailVerification::where('userId', $verify->userId)
                ->delete();

            $user_data = User::find($verify->userId);

            do {

                $code = mt_rand(1000, 9999);
            } while (EmailVerification::where('code', $code)->first());

            EmailVerification::create([
                'code' => $code,
                'userId' => $verify->userId,
                'expiryTime' => Carbon::now()->addMinutes(60),
                //date('Y-m-d H:i:s', strtotime("+$expiry minutes"))
            ]);

            $subject = __('E-mail Verification');
            $emailData = [
                'name' => $user_data->firstName,
                'link' => env('ANGULAR_BASE_URL') . '/verify-email/' . $code
            ];
            Mail::to($user_data->email)
                ->queue(new AccountVerificationEmail($subject, $emailData));

            DB::commit();
            return R::Success(__('Code Verified'), $code);
        } catch (\Exception $e) {
            DB::rollback();
            return $e;
            return R::SimpleError(__('Please try again'));
        }
    }

    public function ResendResetCode()
    {
        $v = Validator::make($this->request->all(), [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $code = $this->request->code;
        $verify = PasswordVerification::where('code', $code)
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Invalid verification code'));
        }

        DB::beginTransaction();

        try {

            PasswordVerification::where('userId', $verify->userId)
                ->delete();

            $user_data = User::find($verify->userId);

            do {

                $code = mt_rand(1000, 9999);
            } while (PasswordVerification::where('code', $code)->first());

            PasswordVerification::create([
                'code' => $code,
                'userId' => $verify->userId,
                'expiryTime' => Carbon::now()->addMinutes(30),
                //date('Y-m-d H:i:s', strtotime("+$expiry minutes"))
            ]);

            $subject = __('E-mail Verification');
            $emailData = [
                'name' => $user_data->firstName,
                'link' => env('ANGULAR_BASE_URL') . '/verify-email/' . $code
            ];
            Mail::to($user_data->email)
                ->queue(new AccountVerificationEmail($subject, $emailData));

            DB::commit();
            return R::Success(__('Code Verified'), $code);
        } catch (\Exception $e) {
            DB::rollback();
            return $e;
            return R::SimpleError(__('Please try again'));
        }
    }
    public function VerifyResetCode()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $verify = PasswordVerification::where('code', $inputs['code'])
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Code is not valid'));
        }


        if ($verify->expiryTime < Carbon::now()) {

            DB::beginTransaction();
            try {

                do {

                    $code = mt_rand(1000, 9999);
                } while (PasswordVerification::where('code', $code)->first());
                $userId = $verify->userId;
                $userData = User::find($verify->userId);
                PasswordVerification::where('userId', $userId)
                    ->delete();

                PasswordVerification::create(['code' => $code, 'userId' => $userId, 'expiryTime' =>  Carbon::now()->addMinutes(25)]);

                $url = env('ANGULAR_BASE_URL') . '/set-password/' . $code;
                $msg = '<a href="' . $url . '">' . __('Reset your password') . '</a>';
                Mail::to($userData->email)->send(new PasswordVerificationEmail(['name' => 'click on the below link to reset your password.'], 'Reset Password', $msg));
                DB::commit();

                return R::SimpleError(__('Verification Successfully'));
            } catch (\Exception $e) {
                DB::rollback();
                return $e;
            }
        }

        $userEmail = User::where('id', $verify->userId)
            ->pluck('email');

        return R::Success(__('User code is valid'), $userEmail);
    }

    public function UserCodeVerification()
    {
        $v = Validator::make($this->request->all(), [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $code = $this->request->code;

        $checkCode = NewUserCodeVerification::where('code', $code)
            ->first();

        if ($checkCode == null ||  $checkCode->expiry_time < Carbon::now()) {
            return R::SimpleError(__('Your code is expired'));
        }

        return R::Success(__('Code is valid'));
    }

    public function ResendCodeVerification()
    {
        $v = Validator::make($this->request->all(), [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $code = $this->request->code;
        $verify = NewUserCodeVerification::where('code', $code)
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Yor verification has been completed please login'));
        }


        DB::beginTransaction();

        try {

            NewUserCodeVerification::where('user_id', $verify->user_id)
                ->delete();

            $user_data = User::find($verify->user_id);

            do {

                $code = mt_rand(1000, 9999);
            } while (NewUserCodeVerification::where('code', $code)->first());

            NewUserCodeVerification::create([
                'code' => $code,
                'user_id' => $verify->user_id,
                'expiry_time' => Carbon::now()->addMinutes(30),
                //date('Y-m-d H:i:s', strtotime("+$expiry minutes"))
            ]);

            $subject = __('E-mail Verification');
            $data = [
                'name' => $user_data->first_name,
                'link' => env('ANGULAR_BASE_URL') . '/set-password/' . $code
            ];
            Mail::to($user_data->email)
                ->queue(new NewUserCodeVerifications($subject, $data));

            DB::commit();
            return R::Success(__('Code Verified'), $code);
        } catch (\Exception $e) {
            DB::rollback();
            return $e;
            return R::SimpleError(__('Please try again'));
        }
    }



    public function ForgotPassword()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'email' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::where('email', $inputs['email'])
            ->first();

        if ($user == null) {
            return R::SimpleError(__('The email you entered is not registered, please check!'));
        }

        DB::beginTransaction();

        try {

            do {

                $code = mt_rand(1000, 9999);
            } while (PasswordVerification::where('code', $code)->first());

            PasswordVerification::create(['code' => $code, 'userId' => $user->id, 'expiryTime' =>  Carbon::now()->addMinutes(25)]);

            DB::commit();
            $url = env('ANGULAR_BASE_URL') . '/reset-password/' . $code;
            $msg = '<a href="' . $url . '">' . __('Reset your password') . '</a>';
            Mail::to($inputs['email'])->send(new PasswordVerificationEmail(['name' => 'click on the below link to reset your password.'], 'Reset Password', $msg));


            return R::Success(__('Check your Email to Reset Password'), $user->firstName);
        } catch (\Exception $e) {
            DB::rollback();
            return R::SimpleError(__('Internal server error, please try again later'));
        }
    }

    public function VerifyCode()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $verify = EmailVerification::where('code', $inputs['code'])
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Code is not valid'));
        }

        if ($verify->expiryTime < Carbon::now()) {
            DB::beginTransaction();
            try {

                do {

                    $code = mt_rand(1000, 9999);
                } while (EmailVerification::where('code', $code)->first());
                $userId = $verify->userId;
                $userData = User::find($verify->userId);
                EmailVerification::where('userId', $userId)
                    ->delete();

                EmailVerification::create(['code' => $code, 'userId' => $userId, 'expiryTime' =>  Carbon::now()->addMinutes(25)]);

                $url = env('ANGULAR_BASE_URL') . '/set-password/' . $code;
                $msg = '<a href="' . $url . '">' . __('Reset your password') . '</a>';
                Mail::to($userData->email)->send(new PasswordVerificationEmail(['name' => 'click on the below link to reset your password.'], 'Reset Password', $msg));
                DB::commit();

                return R::SimpleError(__('Verification Successfully'));
            } catch (\Exception $e) {
                DB::rollback();
                return $e;
            }
        }

        $userEmail = User::where('id', $verify->userId)
            ->pluck('email');

        return R::Success(__('User code is valid'), $userEmail);
    }





    public function ResetPassword()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'code' => 'required',
            'new_password' => 'required|confirmed',
            'new_password_confirmation' => 'required',
        ]);


        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $verify = PasswordVerification::where('code', $this->request->code)
            ->where('expiryTime', '>', date('Y-m-d H:i:s'))
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Code is not valid OR expired, please try again'));
        }

        DB::beginTransaction();

        try {
            PasswordVerification::where('userId', $verify->userId)
                ->delete();

            $newPassword = Hash::make($inputs['new_password']);

            User::where('id', $verify->userId)
                ->update([
                    'password' => $newPassword
                ]);

            // $data = User::with('Customer')
            //     ->find($verify->userId);

            $data = User::find($verify->userId);

            $token = $data->createToken('web')->plainTextToken;
            $data['token'] = $token;

            DB::commit();

            return R::Success(__('Password reset successfully'), $data);
        } catch (\Exception $e) {
            DB::rollback();
            return R::SimpleError(__('Please try again'));
        }
    }

    public function SetUserPassword()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'code' => 'required',
            'password' => 'required',
            'password_confirmation' => 'required',
        ]);


        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $verify = EmailVerification::where('code', $this->request->code)
            ->where('expiryTime', '>', date('Y-m-d H:i:s'))
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Code is not valid OR expired, please try again'));
        }


        DB::beginTransaction();

        try {
            $deleteUserCode = EmailVerification::where('userId', $verify->userId);
            $dd = User::find($verify->userId)
                ->update([
                    'password' => Hash::make($inputs['password']),
                    'emailVerifiedAt' => date('Y-m-d H:i:s')
                ]);


            $user =   User::where('id', $verify->userId)
                ->first();

            $token = $user->createToken('web')->plainTextToken;

            $userData = User::with('Seller')
                ->find($verify->userId);
            $userData['token'] = $token;

            $re =  $deleteUserCode->delete();
            DB::commit();
            return R::Success(__('Password set successfully'), $userData);
        } catch (\Exception $e) {
            DB::rollback();
            // return $e;
            \Log::error($e);
            return R::SimpleError('Please try again');
        }
    }


    public function ChangePassword()
    {

        $inputs = $this->request->all();
        // $inputs['newPassword_confirmation'] = $inputs['newPasswordConfirmation'];

        $v = Validator::make($inputs, [
            'oldPassword' => 'required',
            'newPassword' => 'required|confirmed',
            'newPassword_confirmation' => 'required',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = Auth::user();
        $match = Hash::check($inputs['oldPassword'], $user->password);

        if ($match) {
            $newPassword = Hash::make($inputs['newPassword']);
            $data = $user->update(['password' => $newPassword]);

            return R::Success(__('Changed password successfully'));
        }
        return R::SimpleError(__('Old password did no match'));
    }

    public function SwitchAccount()
    {
        $inputs = $this->request->all();
        $v = Validator::make($this->request->all(), [
            'email' => 'required|email',
            'userType' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::where('email', $this->request->email)
            ->where('userType', $this->request->userType)
            ->first();

        if ($user == null) {
            return R::SimpleError('Record not found as ' . $inputs['userType']);
        }

        $token = $user->createToken('web')->plainTextToken;

        $userData = User::with('UserPermissions.Permission', 'UserRoles.Role.permissions', 'permissions')
            ->where('email', $this->request->email)
            ->first();

        if ($userData->emailVerifiedAt == null) {
            return R::SimpleError(__('Please verifiy your email first'));
        }

        $userData['token'] = $token;

        return R::Success(__('Login Successful'), $userData);
    }

    public function SendLoginCode($user)
    {

        //DB::beginTransaction();

        try {


            $code = null;
            $verify = PasswordVerification::where('userId', $user->id)
                //->where('expiry_time', '>', date('Y-m-d H:i:s'))
                ->first();

            if ($verify == null || $verify->expiryTime < Carbon::now()) {
                if ($verify != null) {
                    PasswordVerification::where('userId', $user->id)
                        ->delete();
                }

                do {

                    $code = mt_rand(1000, 9999);
                } while (PasswordVerification::where('code', $code)->first());





                PasswordVerification::create([
                    'code' => $code,
                    'userId' => $user->id,
                    'expiryTime' =>  Carbon::now()->addMinutes(25)
                ]);
            }

            if ($code == null) {
                $code = $verify->code;
            }


            //DB::commit();

            // $msg =  __('Login Code') ;
            // $m =    Mail::to($user->email)->send(new AuthCodeVerificationEmail(['code' => 'your Login Code. '.$code], 'Login Code', $msg));



            $m =    Mail::to($user->email)->send(new AuthCodeVerificationEmail('Otp Code', $code));


            return true;
        } catch (\Exception $e) {
            DB::rollback();
            return R::SimpleError(__('Internal server error, please try again later'));
        }
    }


    public function AuthVerifyCode()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'code' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $verify = PasswordVerification::where('code', $inputs['code'])
            //->where('expiry_time', '>', date('Y-m-d H:i:s'))
            ->first();

        if ($verify == null) {
            return R::SimpleError(__('Code is not valid'));
        }

        if ($verify->expiryTime < Carbon::now()) {
            DB::beginTransaction();
            try {
                $user = User::find($verify->userId);
                $this->SendLoginCode($user);

                return R::Success('code send', 'otp');

                DB::commit();

                return R::SimpleError(__('Cid'));
            } catch (\Exception $e) {
                DB::rollback();
                return $e;
            }
        } else {

            $user = User::find($verify->userId);


            $token = $user->createToken('web')->plainTextToken;

            $userData = User::with('UserPermissions.Permission', 'UserRoles.Role.permissions', 'permissions')
                ->find($user->id);



            $userData['token'] = $token;

            PasswordVerification::where('userId', $verify->userId)
                ->delete();

            return R::Success(__('Login Successful'), $userData);
        }
    }

    public function TestMail()
    {
        $m =    Mail::to('ismailoffical80@gmail.com')->send(new AuthCodeVerificationEmail('Login Code', '112233'));
    }
}
