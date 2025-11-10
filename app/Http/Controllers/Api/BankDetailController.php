<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Http\Controllers\Controller;
use App\Models\BankDetail;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Validator, Auth, DB, Gate, File, Mail, Hash;
use \Stripe\Stripe;
use App\Services\StripeService;


class BankDetailController extends Controller
{
    protected $perPage = 20;

    public function __construct(Request $request, Helper $helper, StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');
        $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
    }

    public function List()
    {
        $filters = $this->request->all();
        $query = BankDetail::where('userId', Auth::id());


        if (isset($filters['status']) && $filters['status'] != null) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $query->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('list'), isset($filters['page']) ? $query->paginate($filters['perPage']) : $query->get());
    }


    public function ListBySellerId()
    {
        $filters = $this->request->all();
        $validator = Validator::make($filters, [
            'sellerId' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $query = BankDetail::where('userId', $filters['sellerId']);


        if (isset($filters['status']) && $filters['status'] != null) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $query->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('list'), isset($filters['page']) ? $query->paginate($filters['perPage']) : $query->get());
    }

    public function Detail()
    {

        $data = BankDetail::with('seller')->where('userId', auth()->user()->id)->first();

        return R::Success('data', $data);
    }

    // fn to add or update
    public function Add()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'stripeCustomerId' => 'nullable',
            'accountTitle' => 'nullable',
            'stripeAccountId' => 'nullable',
            // 'email' => 'nullable',
            // 'firstName' => 'nullable',
            // 'lastName' => 'nullable',
            'accountNo' => 'nullable',
            'description' => 'nullable'
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        // $r = $this->helper->CreateMangoIban($inputs);

        // if($r == 'error'){
        //     return R::SimpleError('One or several required parameters are incorrect. ');//'213600894'
        // }

        $inputs['userId'] = Auth::id();
        // if(isset($r['Id'])){
        //     $inputs['mangoPayAccountId'] = $r['Id'];
        //     $data = BankDetail::create($inputs);
        // }else{
        //     return R::SimpleError('some error occour');
        // }


             $data = [
                'account_number' => $inputs['accountNo'],//'000123456789'
                'country' => 'US',
                'currency' => 'usd',
                //'object' => 'bank_account',
                'account_holder_name' => $inputs['accountTitle'],
                'account_holder_type' => 'individual',
                //'routing_number' => '110000000',
            ];


            try {

                $response = $this->stripeService->addExternalBankAccount($data,Auth::user());

                $inputs['stripeConnectedId'] = $response['ca'];
                $inputs['stripeBankAccountId'] = $response['token'];
                $inputs['stripeConnectToken'] =  $response['ba'];

                $data = BankDetail::create($inputs);

                $ad = $this->stripeService->Agree($response['ca']); 

                return R::Success('success', $ad->url);
            } catch (\Exception $e) {

                return R::SimpleError($e->getMessage());
                //return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
            }

            //$sp = $this->AddStripeBank($inputs['accountNo']);

            //$this->VerifyStripeBankAccount(Auth::id(), $sp['id']);

            //$inputs['stripeAccountId'] = $sp['id'];
        
    }

    public function SuccessBack($acc)
    {
        $ba = BankDetail::where('stripeConnectedId', $acc)
        ->first();

        if($ba != null){
            $ba->update(['connectionStatus' => 'Connected']);
        }

        return redirect()->away(env('ANGULAR_BASE_URL'));

    }

    public function FailedBack($acc)
    {
        $ba = BankDetail::where('stripeConnectedId', $acc)
        ->first();

        if($ba != null){
            $ba->update(['connectionStatus' => 'Failed']);
        }

        return redirect()->away(env('ANGULAR_BASE_URL'));

    }


    public function Delete()
    {

        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);
        $b = BankDetail::find($inputs['id']);
        $u = User::find($b->userId);
        if($b->stripeAccountId != null){

            $this->stripe->customers->deleteSource(
              $u->stripeId,
              $b->stripeAccountId,
              []
            );
        }

        $b->delete();

        return R::Success(__('Deleted successfully'));
    }

    public function UpdateStatus()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $new = BankDetail::find($inputs['id']);

        $old = BankDetail::where('userId', Auth::id())
            ->where('status', 'active')
            ->first();


        if ($new->id != $old->id) {
            $new->update(['status' => 'active']);
            $old->update(['status' => 'inactive']);
        }


        return R::Success(__('status updated'));

    }


    public function ConnectAccount()
    {
        #connect account created   acct_1Px21Y4a5u0GvcQP
      $data =   $this->stripe->accounts->create([
                  'country' => 'US',
                  'email' => 'codegenio@mail.com',
                  'controller' => [
                    'fees' => ['payer' => 'application'],
                    'losses' => ['payments' => 'application'],
                    'stripe_dashboard' => ['type' => 'express'],
                  ],
                ]);

      return $data;
    }


    public function AddStripeBank()
    {
        // $user = Auth::user();
        // if (!$user->hasStripeCustomer()) {
        //     $customer = $user->createStripeCustomer();
        //    // Log::info('Customer--' . $customer);
        // } else {
        //     $customer = $user->stripeCustomer();
        //     //Log::info('Already Customer--' . $customer);
        // }

        // $u = User::find(Auth::id());



        

        

        $accountId = 'acct_1PyWQc4PJepVSFuZ';   //'acct_1PxMf14fx4eCve2k';

        $data = [
            'account_number' => '000123456789',
            'country' => 'US',
            'currency' => 'usd',
            //'object' => 'bank_account',
            'account_holder_name' => 'Customer',
            'account_holder_type' => 'individual',
            //'routing_number' => '110000000',
        ];


        try {

            $response = $this->stripeService->addExternalBankAccount($accountId, $data);
            return R::Success('success', $response);
        } catch (\Exception $e) {

            return R::SimpleError($e->getMessage());
            //return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }

        


    }

    public function Agree()
    {   
        $accountId = 'acct_1PyWQc4PJepVSFuZ';
        try {

            $response = $this->stripeService->Agree($accountId);
            return R::Success('success', $response);
        } catch (\Exception $e) {

            return R::SimpleError($e->getMessage());
            //return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }


    // public function PayOut()
    // {
    //     try {

    //         $response = $this->stripeService->createPayout('acct_1PxMf14fx4eCve2k','1000', 'usd');
    //         return R::Success('success', $response);
    //     } catch (\Exception $e) {

    //         return R::SimpleError($e->getMessage());
    //         //return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
    //     }
       
    // }

    public function SendFundToAccount()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
            'amount' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $bc = BankDetail::where('userId', $inputs['id'])
        ->where('connectionStatus', 'Connected')
        ->first();

        if($bc == null && $bc->stripeConnectedId == null){
            return R::SimpleError('Not any connected account found');
        }

        try {

            $response = $this->stripeService->TransferToConnectedAccount($inputs['amount'], $bc->stripeConnectedId);
            return R::Success('Funds Transfer successfully', $response);
        } catch (\Exception $e) {

            return R::SimpleError($e->getMessage());
            
        }
       
    }

    public function VerifyStripeBankAccount($id=null,$ba)
    {
        $u = User::find(Auth::id());

      $v =  $this->stripe->customers->verifySource(
          $u->stripeId,
          $ba,
          ['amounts' => [32, 45]]
        );

       return $v;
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

             $bc = BankDetail::where('userId', $inputs['id'])
            ->where('connectionStatus', 'Connected')
            ->first();

            if($bc == null && $bc->stripeConnectedId == null){
                return R::SimpleError('Not any connected account found');
            }

            try {

                $response = $this->stripeService->TransferToConnectedAccount($inputs['amount'], $bc->stripeConnectedId);
                // return R::Success('Funds Transfer successfully', $response);
            } catch (\Exception $e) {

                return R::SimpleError($e->getMessage());
                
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

   
}