<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Validator, Auth, Gate, File, Hash, Storage, App;

use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use App\Models\Order;
use App\Models\User;
use App\Models\Plan;
use App\Mail\StoragePaymentEmail;
use App\Mail\PaymentEmail;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\Car;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use \Stripe\Stripe;

class StripePaymentController extends Controller
{
    //
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
        $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
    }



    public function PayNow($o = null)
    {
        $amount = $o->totalCost;


        DB::beginTransaction();
        try {

            if ($o) {

                $lineItems = [
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => 'Online Payment',
                            ],
                            'unit_amount' => $amount * 100,
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'success_url' => env('API_URL') . '/api/public/stripe/success/' . $o->id,
                    'cancel_url' => env('API_URL') . '/api/public/stripe/cancel/' . $o->id,
                ];

                $session = $this->stripe->checkout->sessions->create($lineItems);

                $prePayment = Order::find($o->id);

                $prePayment->stripeId = $session['payment_intent'];
                $prePayment->save();

                DB::commit();

                return R::Success('Payment Initiated', $session['url']);
            }
        } catch (Exception $e) {
            DB::rollback();
            return R::SimpleError($e->getMessage());
        }
    }

    public function paymentEmail($subject, $subscription)
    {

        $user = User::find($subscription->userId);
        $chk = $subject === 'PaymentSuccess' ? true : false;
        $emailData = [
            'subscription' => $subscription,
            'plan' => SubscriptionPlan::find($subscription->planId),
            'user' => $user,
            'chk' => $chk,
        ];
        $sub = ($chk == true) ? "Subscription Confirmation" : "Subscription Payment Canceled";
        Mail::to($user->email)
            ->queue(new PaymentEmail($sub, $emailData));
    }

    public function PaymentSuccess($sId)
    {

        // try {
        //     $sId = decrypt($sId);
        // } catch (\Exception $e) {
        //     return redirect()->away(env('ANGULAR_BASE_URL'));
        // }

        //$sId =decrypt($sId);
        // $subscription = Subscription::find($sId);
        $trans = Transaction::find($sId);

        if ($trans == null) {
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/cancel');
        }

        DB::beginTransaction();
        try {
            //chk user ha already subscription if then del it

            // $subscription = Subscription::where('userId', $trans->fromUserId)
            // ->where('stripeSubscriptionId', '!=', null)
            // ->where('id', '<>', $trans->subscriptionId)->first();
            // \Log::info('In Success');
            // \Log::info($trans->subscriptionId);
            // \Log::info($subscription);
            // if ($subscription) {

            //     \Stripe\Subscription::update(
            //         $subscription->stripeSubscriptionId,
            //         ['cancel_at_period_end' => true]
            //     );
            //     $subscription->delete();
            // }


            $subscription = Subscription::find($trans->subscriptionId);
            $subscription->update([
                'status' => 'active',
                'subscriptionStatus' => 'PaymentApproved',
                'stripeId' => $trans->stripeId,
            ]);
            //User::find($trans->fromUserId)->update(['hasSubscription' => 1]);
            $trans->update([
                'paymentStatus' => 'PaymentApproved',
                'stripeId' => $trans->stripeId,
            ]);
            $data = Subscription::find($subscription->id);

            $c = Car::find($data->carId);

            if($c != null){
                $c->update(['status' => 'Active']);
            }
            DB::commit();
            $this->paymentEmail('PaymentSuccess', $data);
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/success/' . encrypt($data->userId));
        } catch (\Exception $e) {
            DB::rollback();
            \Log::error($e);
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/cancel');
        }
    }

    public function CancelPayment($sId)
    {

        try {
            $sId = decrypt($sId);
        } catch (\Exception $e) {
            return redirect()->away(env('ANGULAR_BASE_URL'));
        }

        // $subscription = Subscription::find($sId);
        $trans = Transaction::find($sId);



        if ($trans == null) {
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/cancel');
        }

        DB::beginTransaction();
        try {
            $subscription = Subscription::find($trans->subscriptionId);
            if ($subscription) {
                $subscription->delete();
            }
            $trans->update([
                'paymentStatus' => 'PaymentCancelled',
                'stripeId' => $trans->stripeId,
            ]);

            DB::commit();
            $this->paymentEmail("Payment Canceled", $subscription);
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/cancel');
        } catch (\Exception $e) {
            DB::rollback();
            \Log::error($e);
            return redirect()->away(env('ANGULAR_BASE_URL') . '/subscription/cancel');
        }
    }
}
