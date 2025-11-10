<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use \App\Models\User;
use App\Models\SubscriptionPlan;
use App\Models\WebSetting;

class SubscriptionPlanController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
        $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
    }



    public function PublicList()
    {
        $filters = $this->request->all();
        $list = SubscriptionPlan::with('ServiceStations')->where('status', 'Active');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('SubscriptionPlans List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }



    public function List()
    {
        $filters = $this->request->all();
        $list = SubscriptionPlan::with('ServiceStations')->where('id', '>', 0);
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('SubscriptionPlans List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function Add()
    {
        $existingSubscriptionPlanCount = SubscriptionPlan::count();
        // if ($existingSubscriptionPlanCount >= 1) {
        //     return R::SimpleError(__('Maximum number of SubscriptionPlans reached.'));
        // }

        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'title' => 'required|string',
            'price' => 'required|numeric|min:0',
            'description' => 'required|string',
            'serviceStationIds' => 'required|array'
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        DB::beginTransaction();
        try {
            $SubscriptionPlan = SubscriptionPlan::create([
                'title' => $inputs['title'],
                'price' => $inputs['price'],
                'description' => $inputs['description'],
                'duration' => 'month',
                'status' => 'Active',
            ]);

            // Create the SubscriptionPlan on Stripe
            $stripeSubscriptionPlan =  \Stripe\Plan::create([
                'amount' => $SubscriptionPlan->price * 100, // Stripe expects amount in cents
                'currency' => env('CASHIER_CURRENCY') ?? 'usd', // Assuming the currency is USD, adjust if needed
                'interval' =>  $SubscriptionPlan->duration, // Billing interval
                'product' => [
                    'name' => $SubscriptionPlan->title,
                ],
            ]);

            // Update the SubscriptionPlan with Stripe IDs
            $SubscriptionPlan->update([
                'stripePlanId' => $stripeSubscriptionPlan->id,
                'stripeProductId' => $stripeSubscriptionPlan->product,
            ]);

            $SubscriptionPlan->ServiceStations()->attach($inputs['serviceStationIds']);
            $plan = SubscriptionPlan::with('ServiceStations')->find($SubscriptionPlan->id);

            DB::commit();
            return R::Success(__('SubscriptionPlan created successfully'), $plan);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return R::SimpleError(__('Error In Creating SubscriptionPlan' . $e->getMessage()));
        }
    }


    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'title' => 'nullable|string',
            'description' => 'nullable|string',
            'serviceStationIds' => 'required|array',
            // 'price' => 'nullable'
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        DB::beginTransaction();
        try {
            $SubscriptionPlan = SubscriptionPlan::find($inputs['id']);
            if (!$SubscriptionPlan) {
                return R::SimpleError(__('SubscriptionPlan not found'));
            }

            $SubscriptionPlanData = [
                // 'status' => $inputs['status'],
                'title' => $inputs['title'],
                'description' => $inputs['description'],
                // 'price' => $inputs['price'],
            ];
            $SubscriptionPlan->update($SubscriptionPlanData);
            $SubscriptionPlan->ServiceStations()->sync($inputs['serviceStationIds']);
            $plan = SubscriptionPlan::with('ServiceStations')->find($inputs['id']);
            DB::commit();
            return R::Success(__('SubscriptionPlan updated successfully'), $plan);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return R::SimpleError(__('Error in updating SubscriptionPlan'));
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

        $SubscriptionPlan = SubscriptionPlan::with('ServiceStations')->find($inputs['id']);

        if (!$SubscriptionPlan) {
            return R::SimpleError(__('SubscriptionPlan not found'));
        }

        return R::Success('SubscriptionPlan detail', $SubscriptionPlan);
    }


    public function Activate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        SubscriptionPlan::find($inputs['id'])
            ->update(['status' => 'Active']);



        return R::Success(__('Activated successfully'));
    }

    public function Deactivate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        SubscriptionPlan::find($inputs['id'])
            ->update(['status' => 'Inactive']);



        return R::Success(__('Deactivated successfully'));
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
            $SubscriptionPlan = SubscriptionPlan::find($inputs['id']);
            if (!$SubscriptionPlan) {
                return R::SimpleError(__('SubscriptionPlan not found'));
            }

            // Delete the SubscriptionPlan from Stripe
            // \Stripe\SubscriptionPlan::retrieve($SubscriptionPlan->stripeSubscriptionPlanId)->delete();

            // Delete the SubscriptionPlan from the database
            $SubscriptionPlan->ServiceStations()->detach();
            $SubscriptionPlan->delete();


            DB::commit();
            return R::Success(__('SubscriptionPlan deleted successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return R::SimpleError(__('Error in deleting SubscriptionPlan'));
        }
    }
}
