<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use \App\Models\User;
use \App\Models\EmailVerification;
use App\Mail\AccountVerificationEmail;
use App\Models\Consumer;
use App\Models\Facilitator;
use App\Models\Member;
use App\Models\Seller;
use Illuminate\Support\Facades\Log;

class MemberController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = config('constants.per_page');
    }


    public function List()
    {
        $filters = $this->request->all();
        $list = User::with('Subscription.Plan', 'State')->where('userType', 'member');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('firstName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('lastName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['phone']) && $filters['phone'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('phone', 'like', '%' . $filters['phone'] . '%');
            });
        }

        if (isset($filters['type']) && $filters['type'] != 'null') {
            $list->where('userType', $filters['type']);
        }

        if (isset($filters['country']) && $filters['country'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('country', 'like', '%' . $filters['country'] . '%');
            });
        }

        if (isset($filters['city']) && $filters['city'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('city', 'like', '%' . $filters['city'] . '%');
            });
        }

        if (isset($filters['zip']) && $filters['zip'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('zip', 'like', '%' . $filters['zip'] . '%');
            });
        }

        if (isset($filters['stateId']) && $filters['stateId'] !== 'null') {
            $list->whereHas('State', function ($query) use ($filters) {
                $query->where('id', $filters['stateId']);
            });
        }


        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }




    // public function Add()
    // {
    //     $inputs = $this->request->all();

    //     $v = Validator::make($inputs, [
    //         'email' => 'required|email|unique:users,email',
    //         'firstName'  => 'required|string|max:100',
    //         'referralRate'  => 'required|min:0',
    //         'phone' => 'nullable',
    //     ]);

    //     if ($v->fails()) {
    //         return R::ValidationError($v->errors());
    //     }


    //     $password = Str::random(8);
    //     DB::beginTransaction();
    //     try {


    //         $inputs['password'] = Hash::make($password);
    //         $user_data = [
    //             'email' => $inputs['email'],
    //             'firstName' => $inputs['firstName'],
    //             'phone' => $inputs['phone'],
    //             'password' => Hash::make($inputs['password']),
    //             // 'status' => 'inactive',
    //             "userType" => 'seller',
    //         ];


    //         $user = User::create($user_data);
    //         $seller = Seller::create(['userId' => $user->id, 'referralRate' => $inputs['referralRate'], 'referralCode' => 0]);
    //         //generate referral code
    //         $codeLength = 10;
    //         $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';

    //         $code = '';
    //         while (true) {
    //             $code = substr(str_shuffle($characters), 0, $codeLength);
    //             $code = 'REF-' . $code;

    //             try {
    //                 $seller->referralCode = $code;
    //                 $seller->save();
    //                 break;
    //             } catch (\Exception $e) {
    //                 if ($e->getCode() === 23000) {
    //                     continue;
    //                 }
    //                 throw $e;
    //             }
    //         }


    //         if ($this->request->hasFile('image')) {
    //             $file = $this->request->file('image');
    //             $file->storeAs('images/users/', $user->id);
    //         }




    //         do {
    //             $code = mt_rand(1000, 9999);
    //         } while (EmailVerification::where('code', $code)->first());

    //         //$expiry = 120;
    //         EmailVerification::create([
    //             'code' => $code,
    //             'userId' => $user->id,
    //             'expiryTime' => Carbon::now()->addMinutes(10)
    //         ]);

    //         $subject = __('E-mail Verification');
    //         $emailData = [
    //             'name' => $inputs['firstName'],
    //             'password' => $password,
    //             // 'link' => "http://scoutxtra-api.codgenio.com/set-user-password/" . $code
    //             'link' => env('ANGULAR_BASE_URL') . "/reset-password/" . $code
    //         ];


    //         //env('ANGULAR_BASE_URL') . '/verify-email/' . $code
    //         DB::commit();

    //         Mail::to($inputs['email'])
    //             ->send(new AccountVerificationEmail($subject, $emailData));


    //         $userData = User::find($user->id);

    //         return R::Success(__('Added successfully'), $userData);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         Log::error($e);
    //         return R::SimpleError('Error in creating record');
    //     }
    // }

    // admin update
    public function Update()
    {
        $inputs = $this->request->all();


        $v = Validator::make($inputs, [
            'id' => 'required',
            'firstName'  => 'nullable|string|max:100',
            'lastName'  => 'nullable|string|max:100',
            'referralRate'  => 'nullable|min:0',
            'phone' => 'nullable',
            // 'country' => 'nullable',
            'city' => 'nullable',
            'zip' => 'nullable',
            'stateId' => 'required|integer'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }
        $user = User::find($inputs['id']);
        if (!$user) {
            return R::ValidationError(__('Record Not Found'));
        }
        $user_data = [
            'firstName' => $inputs['firstName'] ?? $user->firstName,
            'lastName' => $inputs['lastName'] ?? $user->lastName,
            'phone' => $inputs['phone'] ?? $user->phone,
            // 'country' => $inputs['country'] ?? $user->country,
            'city' => $inputs['city'] ?? $user->city,
            'zip' => $inputs['zip'] ?? $user->zip,
            'stateId' => $inputs['stateId'] ?? $user->stateId,
        ];


        DB::beginTransaction();
        try {

            $user->update($user_data);
            if (isset($inputs['referralRate'])) {
                Seller::where('userId', $user->id)->update(['referralRate' => $inputs['referralRate']]);
            }
            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $file->storeAs('images/users/', $user->id);
            }


            $data = User::with($user->userType)->find($inputs['id']);

            DB::commit();
            return R::Success(__('Updated successfully'), $data);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('Error while updating record');
        }
    }


    public function Detail()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = User::with('Member', 'State')->find($inputs['id']);

        if (!$user) {
            return R::ValidationError(__('User not found'));
        }

        return R::Success('data', $user);
    }

    public function Delete()
    {

        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        DB::beginTransaction();
        try {
            $user = User::find($inputs['id']);
            Member::where('userId', $user->id)->delete();
            $user->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
        }


        return R::Success(__('deleted successfully'));
    }

    public function Activate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        User::find($inputs['id'])
            ->update(['status' => 'active']);



        return R::Success(__('Activated successfully'));
    }

    public function Deactivate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        User::find($inputs['id'])
            ->update(['status' => 'inactive']);



        return R::Success(__('Deactivated successfully'));
    }
}
