<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Http\Controllers\Controller;
use App\Models\WithdrawalRequest;
use Illuminate\Http\Request;
use Validator, Auth, DB, Gate, File, Mail, Hash;
use \Stripe\Stripe;
use App\Models\BankDetail;

class WithdrawalRequestController extends Controller
{
    protected $perPage = 20;

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');

        $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
    }

    public function List()
    {
        $filters = $this->request->all();
        $query = WithdrawalRequest::where('userId', Auth::id());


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

        $query = WithdrawalRequest::where('userId', $filters['sellerId']);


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
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $data = WithdrawalRequest::with('seller')->where('id', $inputs['id'])->get();

        return R::Success('data', $data);
    }

    // fn to add or update
    public function Add()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'amount' => 'nullable',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        // $r = $this->helper->CreateMangoIban($inputs);

        // if($r == 'error'){
        //     return R::SimpleError('One or several required parameters are incorrect. ');//'213600894'
        // }

        $inputs['userId'] = Auth::id();
        $inputs['status'] = 'pending';
        $inputs['paymentStatus'] = 'pending';
        // if(isset($r['Id'])){
        //     $inputs['mangoPayAccountId'] = $r['Id'];
        //     $data = WithdrawalRequest::create($inputs);
        // }else{
        //     return R::SimpleError('some error occour');
        // }

        $data = WithdrawalRequest::create($inputs);

        return R::Success(__('Added successfully'), $data);
    }


    public function Delete()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        WithdrawalRequest::where('id', $inputs['id'])->delete();
        return R::Success(__('Deleted successfully'));
    }

    public function UpdateStatusApprove()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $req = WithdrawalRequest::find($inputs['id']);
        

        $this->PayOut($req->amount,$req->userId);




        $req->update(['status' => 'approved']);
        // $new = WithdrawalRequest::find($inputs['id']);

        // $old = WithdrawalRequest::where('userId', Auth::id())
        //     ->where('status', 'active')
        //     ->first();


        // if ($new->id != $old->id) {
        //     $new->update(['status' => 'active']);
        //     $old->update(['status' => 'inactive']);
        // }


        return R::Success(__('status updated'));

    }


    public function UpdateStatusReject()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
            'rejectionReason' => 'required'
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $req = WithdrawalRequest::find($inputs['id']);
        $req->update(['status' => 'rejected']);
        $req->update(['rejectionReason' => $inputs['rejectionReason']]);


        return R::Success(__('status updated'));

    }


    public function PayOut($amount,$id)
    {   

        $bank = BankDetail::where('userId', $id)
        ->where('status', 'active')
        ->first();
        
        $po = $this->stripe->payouts->create([
          'amount' => $amount*100,
          "method" =>  "standard",
          'currency' => 'usd',
          'destination' => $bank->stripeAccountId,
          'source_type' => 'bank_account'
        ]);

        return $po;
    }

}