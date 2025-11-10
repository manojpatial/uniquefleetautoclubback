<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use Laravel\Cashier\Cashier;
use \Stripe\Stripe;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use GPBMetadata\Google\Api\Auth as ApiAuth;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentIntent;
use Illuminate\Support\Facades\Config;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SubscriptionController extends Controller
{


    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
    }

    public function MemberSubscriptionList()
    {
        $filters = $this->request->all();
        $list = Subscription::with('Plan.ServiceStations', 'Car')->where('userId', $filters['memberId']);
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

    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'endDate' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $setting = Subscription::find($inputs['id']);
        if (!$setting) {
            return R::SimpleError(__('No Record Found'));
        }
        $setting->update($inputs);

        $res_data = Subscription::find($inputs['id']);
        return R::Success(__('Updated Successfully'), $res_data);
    }


    // public function showSubscription()
    // {

    //     try {
    //         DB::beginTransaction();
    //         $plans = Plan::where('status', 'active')->get();
    //         $user = Auth::user();
    //         $subscription = $user->Subscription()->first();
    //         $data = [
    //             'user' => $user,
    //             'plans' => $plans,
    //             'currentSubscription' => $subscription ? $subscription : null,
    //         ];
    //         DB::commit();
    //         return R::Success('Plans List', $data);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         Log::error($e);
    //         return R::SimpleError('error', ['error' => $e->getMessage()]);
    //     }
    // }

    public function PayNow($amount = null, $transaction = null, $customer)
    {
        $amount = $amount;
        $plan = SubscriptionPlan::find($transaction->planId);
        DB::beginTransaction();
        try {

            if ($transaction) {

                $lineItems = [
                    'customer' => $customer->id,
                    'line_items' => [
                        [
                            // 'price_data' => [
                            //     'currency' => 'usd',
                            //     'product_data' => [
                            //         'name' => 'Online Payment',
                            //     ],
                            //     'unit_amount' => $amount * 100,
                            // ],
                            'price' => $plan->stripePlanId,
                            'quantity' => 1,
                        ]
                    ],
                    'mode' => 'subscription',
                    'success_url' => env('API_URL') . '/api/public/stripe/success/' . $transaction->id, //encrypt($transaction->id),
                    'cancel_url' => env('API_URL') . '/api/public/stripe/cancel/' . $transaction->id,//encrypt($transaction->id),
                ];

                $session = $this->stripe->checkout->sessions->create($lineItems);

                $prePayment = Transaction::find($transaction->id);


                if (isset($session)) {
                    // $prePayment->stripeId = $session['payment_intent'];
                    $prePayment->stripeId = $session->id;
                    // dump($session['payment_intent']);
                } else {
                    // Handle the case where payment_intent is not set
                    DB::rollback();
                    return R::SimpleError("Payment intent not generated.");
                }
                // $prePayment->stripeId = $session['payment_intent'];

                $prePayment->save();
                // $this->paymentEmail($amount, $inputs['name'], $inputs['email'], "Payment Successfully Completed");
                DB::commit();

                return $session['url'];
            }
        } catch (\Exception $e) {
            DB::rollback();
            // $this->paymentEmail($amount, $inputs['name'], $inputs['email'], "Payment Declined");
            //return R::SimpleError($e->getMessage());
            Log::info($e);
            return R::SimpleError($e);
        }
    }
    // new function 
    public function processSubscription()
    {

        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'planId' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $user = Auth::user();
        if (!$user->hasStripeCustomer()) {
            $customer = $user->createStripeCustomer();
            Log::info('Customer--' . $customer);
        } else {
            $customer = $user->stripeCustomer();
            Log::info('Already Customer--' . $customer);
        }

        $plan = SubscriptionPlan::find($inputs['planId']);
        if (!$plan) {
            return R::SimpleError('Plan not found');
        }

        DB::beginTransaction();
        try {
            $currentDate = now(); // Get the current date and time
            // $endDate = $currentDate->copy()->addDays($plan->numOfDays);
            switch ($plan->duration) {
                case 'day':
                    $endDate = $currentDate->copy()->addDays(1);
                    break;
                case 'week':
                    $endDate = $currentDate->copy()->addWeeks(1);
                    break;
                case 'month':
                    $endDate = $currentDate->copy()->addMonths(1);
                    break;
                case 'year':
                    $endDate = $currentDate->copy()->addYears(1);
                    break;
                default:
                    // Handle if duration is not recognized
                    throw new \Exception('Invalid duration value');
            }
            $sub = [
                'userId' => $user->id,
                'planId' => $inputs['planId'],
                'userName' => $user->firstName,
                'startDate' => $currentDate,
                'endDate' => $endDate,
                'status' => 'inactive',
                'amount' => $plan->price,
            ];
            $subscription = Subscription::create($sub);
            // $res = Transaction::create([
            //     'userId' => $user->id,
            //     'subscriptionId' => 0,
            //     'planId' => $inputs['planId'],
            //     'amount' => $plan->amount,
            //     'description' => "Subscription Initiated by facilitator {$user->email}",
            //     'userName' => $user->firstName,
            // ]);
            $transaction = Transaction::create([
                'fromUserId' => $user->id,
                'subscriptionId' => $subscription->id,
                'planId' => $plan->id,
                'userName' => $user->firstName,
                'amount' => +$plan->price,
                'description' => "Subscription Initiated by member {$user->email}",
            ]);
            Log::info('Testttxxcccccccccccccc');
            $res = $this->PayNow($plan->price, $transaction, $customer);
            Log::info('Testttxxcccccccccccccc22');
            Log::error($res);
            DB::commit();
            return R::Success('Subscription created successfully', $res);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('error creating subscription', $e);
        }
    }
}
