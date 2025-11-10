<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Validator, DB, Gate, File, Mail, Hash, Storage, App;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use App\Models\Plan;
use Illuminate\Support\Facades\Log;
use App\Models\Subscription;
use App\Models\User;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;

class StripeWebhookController
{

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
    }
    //
    public function All()
    {
        $payload = $this->request->all();

        // Handle successful payment event
        Log::warning('#############################################################################');
        Log::warning("webhook call");
        Log::warning($payload['type']);
        Log::error($payload);
        switch ($payload['type']) {
            case 'customer.subscription.updated':
                return $this->handleSubscriptionUpdated($payload);
            case 'customer.subscription.created':
                return $this->handleSubscriptionCreated($payload);
            case 'customer.subscription.renewed':
                return $this->handleSubscriptionRenewed($payload);
                // case 'checkout.session.completed':
                //     return $this->handleSessionCompleted($payload);
            default:
                return $this->handleOtherWebhookEvents($payload);
        }

        return R::Success('Successful Reached');
    }
    public function handleInvoicePaymentSucceeded($payload)
    {
        // Handle successful payment event
    }
    public function handlePaymentIntentFailed($payload)
    {
        // Handle successful payment event
    }
    public function handlePaymentIntentSuccess($payload)
    {
        // Handle successful payment event
    }

    public function handleSessionCompleted($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Session completed:', $payload);
        // $subscriptionId = $payload['data']['object']['id'];
        // $subscriptionId = $payload['data']['object']['id'];

        // Update the subscription ID in your database
        // Subscription::where('stripe_subscription_id', $subscriptionId)
        //     ->update(['status' => 'active']);
        return R::Success('Subscription created');
    }

    // Handle failed payment event
    public function handleInvoicePaymentFailed($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Invoice payment failed:', $payload);
        return R::Success('Invoice payment failed');
    }

    // Handle subscription updated event
    public function handleSubscriptionUpdated($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Subscription updated:', $payload);
        return R::Success('Subscription updated');
    }

    // Handle subscription deleted event
    public function handleSubscriptionDeleted($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Subscription deleted:', $payload);
        return R::Success('Subscription deleted');
    }

    // Handle subscription created event
    public function handleSubscriptionCreated($payload)
    {
        Log::info('In Subscription created Method');
        $subscriptionId = $payload['data']['object']['id'];
        $customerId = $payload['data']['object']['customer'];
        $planId = $payload['data']['object']['plan']['id'];
        Log::info('SubscriptionId' . '=>' . $subscriptionId);
        Log::info('CustomerId' . '=>' . $customerId);
        Log::info('planId' . '=>' . $planId);
        $user = User::where('stripeId', $customerId)->first();
        Log::error($user);
        $plann = SubscriptionPlan::where('stripePlanId', $planId)->first();
        Log::info($plann);
        $res = Subscription::where('userId', $user->id)->where('planId', $plann->id)
            ->update(['stripeSubscriptionId' => $subscriptionId]);
        Log::info($res);
        return R::Success('Subscription created');
    }

    // Handle subscription paused event
    public function handleSubscriptionPaused($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Subscription paused:', $payload);
        return R::Success('Subscription paused');
    }

    // Handle subscription canceled event
    public function handleSubscriptionCanceled($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Subscription canceled:', $payload);
        return R::Success('Subscription canceled');
    }

    // Handle subscription renewed event
    public function handleSubscriptionRenewed($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Subscription renewed:', $payload);
        Log::warning($payload['type']);

        // Assuming the webhook payload contains subscription and user information
        $stripeCustomerId = $payload['data']['object']['customer'];
        $stripePlanId = $payload['data']['object']['items']['data'][0]['plan']['id'];

        // Retrieve user and plan based on Stripe IDs
        // $user = User::where('stripeId', $stripeCustomerId)->first();
        // $plan = Plan::where('stripePlanId', $stripePlanId)->first();

        // // Check if user and plan exist
        // if (!$user || !$plan) {
        //     return R::SimpleError('User or plan not found');
        // }

        // Extract other necessary information from the payload
        $stripeSubscriptionId = $payload['data']['object']['id'];
        $startDate = $payload['data']['object']['current_period_start'];
        $endDate = $payload['data']['object']['current_period_end'];
        $paymentStatus = 'PaymentApproved'; // Assuming the renewal is successful

        // SubscriptionHistory::create([
        //     'userId' => $user->id,
        //     'planId' => $plan->id,
        //     'stripeSubscriptionId' => $stripeSubscriptionId,
        //     'userName' => $user->firstName,
        //     'amount' => $plan->amount, // Adjust this based on your plan amount field
        //     'startDate' => $startDate,
        //     'endDate' => $endDate,
        //     'paymentStatus' => $paymentStatus,

        // ]);


        // $subscription = $user->Subscription()->latest()->first();
        // $subscription = Subscription::where('stripeSubscriptionId', $stripeSubscriptionId)->first();
        // Transaction::create([
        //     'userId' => $user->id,
        //     'subscriptionId' => $subscription->id,
        //     'planId' => $plan->id,
        //     'amount' => $plan->price,
        //     'description' => "Subscription renewed by customer {$user->email}",
        //     'userName' => $user->firstName,
        //     'paymentStatus' => 'PaymentApproved'
        // ]);

        return R::Success('Subscription renewed');
    }


    // Handle other webhook events
    public function handleOtherWebhookEvents($payload)
    {
        // Log the event or perform any necessary actions
        Log::info('Other webhook event:', $payload);
        return R::Success('Other webhook event');
    }
}
