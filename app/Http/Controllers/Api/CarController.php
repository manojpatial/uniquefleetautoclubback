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
use App\Models\Car;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;


class CarController extends Controller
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
        $list = Car::where('status', 'active');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function List()
    {
        $filters = $this->request->all();
        $userId = auth()->user()->id;
        $list = Car::where('userId', $userId)->with('Subscriptions.Plan.ServiceStations', );
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['status']) && $filters['status'] != null) {
            $list->where('status', $filters['status']);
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
            'make' => 'required',
            'model' => 'required',
            'year' => 'required',
            'vin' => 'required',
            // 'planId' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $car = Car::create([
            'userId' => auth()->id(),
            'make' => $inputs['make'],
            'model' => $inputs['model'],
            'year' => $inputs['year'],
            'vin' => $inputs['vin'],
        ]);

        // Create the subscription
        /* Subscription::create([
             'userId' => auth()->id(),
             'planId' => $inputs['planId'],
             'carId' => $car->id,
             'startDate' => now(),
             'endDate' => now()->addMonth(), // Assuming a monthly subscription
         ]);*/

        // $data = Car::create($inputs);

        //return R::Success('Added Successfully', $data);

        $user = Auth::user();
        if (!$user->hasStripeCustomer()) {
            $customer = $user->createStripeCustomer();
            Log::info('Customer--' . $customer);
        } else {
            $customer = $user->stripeCustomer();
            Log::info('Already Customer--' . $customer);
        }
        if (isset($inputs['planId']) && !empty($inputs['planId']) && $inputs['planId'] != 'null') {
            $plan = SubscriptionPlan::find($inputs['planId']);
            if (!$plan) {
                return R::SimpleError('Plan not found');
            }
            try {

                DB::beginTransaction();
                // Create the car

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
                    'carId' => $car->id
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

                //$car->update(['status' => 'Active']);

                return R::Success('Subscription created successfully', $res);
            } catch (\Exception $e) {
                DB::rollback();
                Log::error($e);
                return R::SimpleError('error creating subscription', $e);
            }
        } else {
            return R::Success('Added Successfully', $car);
        }



    }

    public function subscribePlan()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'planId' => 'required',
            'carId' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $car = Car::where('id', $inputs['carId']);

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
        try {

            DB::beginTransaction();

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
                'carId' => $inputs['carId'],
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

            $car->update(['status' => 'Active']);

            return R::Success('Subscription created successfully', $res);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('error creating subscription', $e);
        }


    }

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


    public function Totaled()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'carId' => 'required',
            'subscriptionId' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $car = Car::find($inputs['carId']);
        if (!$car) {
            return R::SimpleError(__('No Record Found'));
        }

        $subscription = Subscription::find($inputs['subscriptionId']);
        if (!$subscription) {
            return R::SimpleError(__('No Record Found'));
        }

        $code = Str::random(8);

        $data = [
            'code' => $code
        ];

        $car->update([
            'totaled_status' => 1,
            'totaled_at' => now(),
            'status' => 'Inactive',
            'totaled_discount_code' => $code
        ]);

        $subscription->update([
            'status' => 'inactive'
        ]);


        //$res_data = Car::find($inputs['carId']);

        return R::Success(__('Car Totaled Successfully'), $data);
    }


    /* public function Update()
     {
         $inputs = $this->request->except('logo');
         $v = Validator::make($inputs, [
             'id' => 'required',
             'title' => 'nullable|string',
             'description' => 'nullable|string',
             'pinned' => 'nullable'
         ]);

         if ($v->fails()) {
             return R::ValidationError($v->errors());
         }

         // Check if the pinned value is 1 in the incoming request
         if (isset($inputs['pinned']) && $inputs['pinned'] == 1) {
             // Update any existing news item with pinned value 1 to 0
             News::where('pinned', 1)->update(['pinned' => 0]);
         }

         $news = News::find($inputs['id']);
         if (!$news) {
             return R::SimpleError(__('No Record Found'));
         }
         $news->update($inputs);

         if ($this->request->hasFile('logo')) {
             $file = $this->request->file('logo');
             $result = $file->storeAs('images/news/logo', $news->id);
         }

         $res_data = News::find($inputs['id']);
         return R::Success(__('Updated Successfully'), $res_data);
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

         $news = News::find($inputs['id']);

         if (!$news) {
             return R::SimpleError(__('No Record Found'));
         }

         return R::Success('data', $news);
     }*/
    public function Delete()
    {

        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        try {
            $car = Car::find($inputs['id']);
            $car->delete();
        } catch (\Exception $e) {
            Log::error($e);
            return R::SimpleError(__("Error In Del Record"));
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

        $car = Car::find($inputs['id']);

        if (!$car) {
            return R::SimpleError(__('No Record Found'));
        }

        $car->update(['status' => 'Active']);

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

        $car = Car::find($inputs['id']);

        if (!$car) {
            return R::SimpleError(__('No Record Found'));
        }

        $car->update(['status' => 'Inactive']);

        return R::Success(__('Deactivated successfully'));
    }

}
