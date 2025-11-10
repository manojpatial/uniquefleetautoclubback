<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use \App\Models\User;
use \App\Models\EmailVerification;
use App\Mail\AccountVerificationEmail;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\Wallet;
use Validator;
use Illuminate\Support\Facades\Log, DB, Auth, Mail, Storage, Hash, File;

class RegistrationController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
    }


    public function Register()
    {
        $inputs = $this->request->except('image');
        $v = Validator::make($inputs, [
            'email' => 'required|string|max:50',
            'password' => 'required|confirmed',
            'password_confirmation' => 'required',
            'firstName' => 'required|string|max:100',
            'phone' => 'nullable|string|max:15',
            // 'userType' => 'required|in:Customer',
            // 'dateOfBirth' =>  'nullable',
            // 'country' => 'nullable',
            // 'state' => 'nullable|string|max:255',
            // 'city' => 'nullable',
            // 'fcm_token' => 'nullable'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }


        $check1 = User::where('email', $inputs['email'])
            ->whereNotNull('emailVerifiedAt')
            ->count();

        if ($check1 > 0) {
            return R::SimpleError(__('Email already exist'));
        }

        $check2 = User::where('email', $inputs['email'])
            ->whereNull('emailVerifiedAt')
            ->first();

        DB::beginTransaction();
        try {

            if ($check2) {

                $vCheck = EmailVerification::where('userId', $check2->id)
                    ->first();

                if ($vCheck->expiryTime > Carbon::now()) {
                    return R::SimpleError(__('Please check your email for verification'));
                } else {

                    $vCheck->delete();

                    $check2->delete();
                }
            }

            $user_data = [
                'email' => $inputs['email'],
                'firstName' => $inputs['firstName'],
                'password' => Hash::make($inputs['password']),
                'userType' => 'Customer',
                'fcm_token' => $inputs['fcm_token'] ?? null,
            ];
            $user = User::create($user_data);

            do {

                $code = mt_rand(1000, 9999);
            } while (EmailVerification::where('code', $code)->first());

            $expiry = 120;
            EmailVerification::create([
                'code' => $code,
                'userId' => $user->id,
                'expiryTime' => Carbon::now()->addMinutes(20)
            ]);

            $subject = 'E-mail Verification';
            $data = [
                'name' => $inputs['firstName'],
                'link' => env('ANGULAR_BASE_URL') . "/verify-email/" . $code,
                'code' => $code,
            ];

            // Mail::to($inputs['email'])
            //     ->queue(new AccountVerificationEmail($subject, $data));
            Mail::to($inputs['email'])
                ->send(new AccountVerificationEmail($subject, $data));

            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $result = $file->storeAs('images/users', $user->id);
            }


            $user = User::find($user->id);

            DB::commit();
            return R::Success(__('Verification link send to your email address'), $code);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error("error in register user");
            Log::error($e->getMessage());
            return R::SimpleError(__("Can't register due to some error please try again"));
        }
    }

    public function MemberRegister()
    {
        $inputs = $this->request->except('image');
        $v = Validator::make($inputs, [
            'email' => 'required|string|max:50',
            'password' => 'required|confirmed',
            'password_confirmation' => 'required',
            'firstName' => 'required|string|max:100',
            'lastName' => 'required|string|max:100',
            'phone' => 'nullable|string|max:15',
            'referralCode' => 'nullable',
            // 'country' => 'nullable',
            'city' => 'nullable',
            'zip' => 'nullable',
            'stateId' => 'required|integer'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }


        $check1 = User::where('email', $inputs['email'])
            ->whereNotNull('emailVerifiedAt')
            ->count();

        if ($check1 > 0) {
            return R::SimpleError(__('Email already exist'));
        }

        $check2 = User::where('email', $inputs['email'])
            ->whereNull('emailVerifiedAt')
            ->first();

        DB::beginTransaction();
        try {

            if ($check2) {

                $vCheck = EmailVerification::where('userId', $check2->id)
                    ->first();

                if ($vCheck->expiryTime > Carbon::now()) {
                    return R::SimpleError(__('Please check your email for verification'));
                } else {

                    $vCheck->delete();

                    $check2->delete();
                }
            }

            $user_data = [
                'email' => $inputs['email'],
                'firstName' => $inputs['firstName'],
                'lastName' => $inputs['lastName'],
                'phone' => $inputs['phone'],
                'password' => Hash::make($inputs['password']),
                'userType' => 'member',
                'stateId' => $inputs['stateId'],
                // 'country' => $inputs['country'],
                'city' => $inputs['city'],
                'zip' => $inputs['zip'],
            ];
            $user = User::create($user_data);
            if (isset($inputs['referralCode'])) {
                $refCode = $inputs['referralCode'];
                Member::create(['userId' => $user->id, 'referralCode' => $inputs['referralCode']]);
                //update seller wallet balance
                $seller = User::with('Seller')->whereHas('Seller', function ($query) use ($refCode) {
                    $query->where('referralCode',  $refCode);
                })->first();
                if (!$seller) {
                    DB::rollback();
                    return R::SimpleError(__("Can't register due to invalid code"));
                }
                // update the wallet
                $wallet = Wallet::where('userId', $seller->id)->first();
                if (!$wallet) {
                    Wallet::create(['userId' => $seller->id, 'amount' => $seller->Seller->referralRate]);
                } else {
                    $updatedAmount = $wallet->amount + $seller->Seller->referralRate;
                    $wallet->update(['amount' => $updatedAmount]);
                }

                $transaction = Transaction::create(
                    [
                        'toUserId' => $seller->id,
                        'amount' =>  $seller->Seller->referralRate,
                        'type' => 'Wallet',
                        'description' => "Amount Added in Seller Wallet Name {$seller->firstName} On Registration Of Member Name {$user->firstName}",
                        'paymentStatus' => 'Complete'
                    ]
                );
            } else {
                Member::create(['userId' => $user->id]);
            }
            do {

                $code = mt_rand(1000, 9999);
            } while (EmailVerification::where('code', $code)->first());

            $expiry = 120;
            EmailVerification::create([
                'code' => $code,
                'userId' => $user->id,
                'expiryTime' => Carbon::now()->addMinutes(20)
            ]);

            $subject = 'E-mail Verification';
            $data = [
                'name' => $inputs['firstName'],
                'link' => env('ANGULAR_BASE_URL') . "/verify-email/" . $code,
                'code' => $code,
            ];

            // Mail::to($inputs['email'])
            //     ->queue(new AccountVerificationEmail($subject, $data));
            Mail::to($inputs['email'])
                ->send(new AccountVerificationEmail($subject, $data));

            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $result = $file->storeAs('images/users', $user->id);
            }


            $user = User::find($user->id);

            DB::commit();
            return R::Success(__('Verification link send to your email address'), $code);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error("error in register user");
            Log::error($e);
            return R::SimpleError(__("Can't register due to some error please try again"));
        }
    }
}
