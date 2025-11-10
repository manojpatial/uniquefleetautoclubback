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
use App\Models\Seller;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\Log;

class SalePersonController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = config('constants.per_page');
    }


    // view referral history
    public function ReferralHistory()
    {
        $filters = $this->request->all();
        $seller = User::with('Seller')->find($filters['id']);
        $refCode = $seller->seller->referralCode;

        //get all member user with this referral code
        $members = User::whereHas('member', function ($query) use ($refCode) {
            $query->where('referralCode', $refCode);
        });

        // return R::Success('Member List', $members);
        return R::Success(__('List'), isset($filters['page']) ? $members->paginate($filters['perPage']) : $members->get());
    }

    public function SellerPaymentHistory()
    {
        $filters = $this->request->all();
        $transaction = Transaction::where('toUserId', $filters['id'])->orderBy('created_at', 'desc');
        // return R::Success('payments', $transaction);
        return R::Success(__('List'), isset($filters['page']) ? $transaction->paginate($filters['perPage']) : $transaction->get());
    }

    public function SellerWallet()
    {
        $filters = $this->request->all();
        $wallet = Wallet::where('userId', $filters['id'])->first();
        return R::Success('payments', $wallet);
        // return R::Success(__('List'), isset($filters['page']) ? $transaction->paginate($filters['perPage']) : $transaction->get());
    }

    //seller payout by admin
    public function Payout()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
            'amount' => 'required'
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        //get seller user 
        $seller = User::find($inputs['id']);
        if (!$seller) {
            return R::SimpleError('Invalid Id');
        }

        DB::beginTransaction();
        try {

            $wallet = Wallet::where('userId', $seller->id)->first();
            if (!$wallet) {
                return R::SimpleError('No Wallet found');
            }
            // check wallet amount is enough to perform transaction
            if (!($wallet->amount >= $inputs['amount'])) {
                return R::SimpleError('Enter Valid Amount');
            }

            $transaction = Transaction::create([
                'fromUserId' => Auth::id(),
                'toUserId' => $inputs['id'],
                'amount' => '-' . $inputs['amount'],
                'type' => 'Payout',
                'description' => "Amount Payout By Admin Name " . Auth::user()->firstName . " To Seller Name " . $seller->firstName,
                'paymentStatus' => 'Complete'

            ]);

            //update seller wallet
            $updatedAmount = $wallet->amount - $inputs['amount'];
            $wallet->update(['amount' => $updatedAmount]);
            // $resp = Wallet::find($wallet->id);
            DB::commit();
            return R::Success('Transaction created successfully', $transaction);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return R::SimpleError($e->getMessage());
        }
    }


    public function List()
    {
        $filters = $this->request->all();
        $list = User::with('Seller', 'Wallet', 'State')->where('userType', 'seller');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('firstName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('lastName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['type']) && $filters['type'] != 'null') {
            $list->where('userType', $filters['type']);
        }

        if (isset($filters['phone']) && $filters['phone'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('phone', 'like', '%' . $filters['phone'] . '%');
            });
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




    public function Add()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'email' => 'required|email|unique:users,email',
            'firstName' => 'nullable|string|max:100',
            'lastName' => 'nullable|string|max:100',
            // 'referralRate' => 'required|numeric|min:0|max:999999.99',
            'referralRate' => 'required|numeric|min:0|max:999999.99',
            'phone' => 'nullable',
            // 'country' => 'nullable',
            'city' => 'nullable',
            'zip' => 'nullable',
            'stateId' => 'required|integer'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }


        $password = Str::random(8);
        DB::beginTransaction();
        try {


            $inputs['password'] = Hash::make($password);
            $user_data = [
                'email' => $inputs['email'],
                'firstName' => $inputs['firstName'],
                'lastName' => $inputs['lastName'],
                'phone' => $inputs['phone'],
                'password' => Hash::make($inputs['password']),
                // 'status' => 'inactive',
                "userType" => 'seller',
                // 'country' => $inputs['country'],
                'city' => $inputs['city'],
                'zip' => $inputs['zip'],
                'stateId' => $inputs['stateId'],
            ];


            $user = User::create($user_data);
            $seller = Seller::create(['userId' => $user->id, 'referralRate' => $inputs['referralRate'], 'referralCode' => 0]);
            //generate referral code
            $codeLength = 10;
            $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';

            $code = '';
            while (true) {
                $code = substr(str_shuffle($characters), 0, $codeLength);
                $code = 'REF-' . $code;

                try {
                    $seller->referralCode = $code;
                    $seller->save();
                    break;
                } catch (\Exception $e) {
                    if ($e->getCode() === 23000) {
                        continue;
                    }
                    throw $e;
                }
            }


            Wallet::create(['userId' => $user->id, 'amount' => 0]);
            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $file->storeAs('images/users/', $user->id);
            }




            do {
                $code = mt_rand(1000, 9999);
            } while (EmailVerification::where('code', $code)->first());

            //$expiry = 120;
            EmailVerification::create([
                'code' => $code,
                'userId' => $user->id,
                'expiryTime' => Carbon::now()->addMinutes(10)
            ]);

            $subject = __('E-mail Verification');
            $emailData = [
                'name' => $inputs['firstName'],
                'password' => $password,
                // 'link' => "http://scoutxtra-api.codgenio.com/set-user-password/" . $code
                'link' => env('ANGULAR_BASE_URL') . "set-password/" . $code
            ];


            //env('ANGULAR_BASE_URL') . '/verify-email/' . $code
            DB::commit();

            Mail::to($inputs['email'])
                ->send(new AccountVerificationEmail($subject, $emailData));


            $userData = User::with('Seller')->find($user->id);

            return R::Success(__('Added successfully'), $userData);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('Error in creating record');
        }
    }

    // admin update
    public function Update()
    {
        $inputs = $this->request->all();


        $v = Validator::make($inputs, [
            'id' => 'required',
            'firstName' => 'nullable|string|max:100',
            'lastName' => 'required|string|max:100',
            'email' => 'required|string',
            // 'referralRate'  => 'nullable|min:0',
            'referralRate' => 'required|numeric|min:0|max:999999.99',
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
            'lastName' => $inputs['lastName'] ?? $user->firstName,
            'email' => $inputs['email'] ?? $user->email,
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

        $user = User::with('Seller', 'Wallet', 'State')->find($inputs['id']);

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
            Seller::where('userId', $user->id)->delete();
            $user->delete();
            DB::commit();

            return R::Success(__('deleted successfully'));
        } catch (\Exception $e) {
            DB::rollback();
            //return $e;
            return R::SimpleError(('This user can not be deleted as it has dependent bank records!'));
        }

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

    public function DownloadImage($id)
    {

        $path = storage_path("app/images/users/$id");
        if (!File::exists($path)) {
            $path = public_path("images/avatars/no-thumbnail.jpg");
        }

        $file = File::get($path);
        $type = File::mimeType($path);
        $response = \Response::make($file, 200);
        $response->header("Content-Type", $type);


        return $response;
    }


    public function getUser()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        try {
            $userId = decrypt($inputs['id']);
        } catch (\Exception $e) {
            // return redirect()->away(env('ANGULAR_BASE_URL'));
            // return R::ValidationError(__('Invalid User Id'));
            return R::SimpleError(__('Invalid User Id'));
        }

        $user = User::with('Subscription.Plan')->find($userId);

        if (!$user) {
            return R::ValidationError(__('User not found'));
        }

        return R::Success('data', $user);
    }

    // Seller Panel

    public function DashboardDetail()
    {

        $user = User::with('Seller', 'Wallet', 'State')->find(Auth::id());

        if (!$user) {
            return R::ValidationError(__('User not found'));
        }

        // Get the count of members who used the seller's referral code
        $memberCount = User::whereHas('member', function ($query) use ($user) {
            $query->where('referralCode', $user->seller->referralCode);
        })->count();

        // Include the member count in the response
        $userData = $user->toArray();
        $userData['referralCount'] = $memberCount;


        return R::Success('data', $userData);
    }

    public function SellerReferralHistory()
    {
        //get the referral code of seller
        $filters = $this->request->all();
        $seller = User::with('Seller')->find(Auth::id());
        $refCode = $seller->seller->referralCode;

        //get all member user with this referral code
        $members = User::whereHas('member', function ($query) use ($refCode) {
            $query->where('referralCode', $refCode);
        });

        // return R::Success('Member List', $members);
        return R::Success(__('List'), isset($filters['page']) ? $members->paginate($filters['perPage']) : $members->get());
    }

    public function PaymentReferralHistory()
    {
        $filters = $this->request->all();
        $transaction = Transaction::with('Seller.Wallet')->where('toUserId', Auth::id())->orderBy('created_at', 'desc');
        // return R::Success('payments', $transaction);
        return R::Success(__('List'), isset($filters['page']) ? $transaction->paginate($filters['perPage']) : $transaction->get());
    }
}
