<?php
namespace App\Services;


use \Stripe\Stripe;
use \Stripe\Account;
use \Stripe\Payout;
use \Stripe\Token;
use  \Stripe\AccountLink;
use \Stripe\Transfer;

class StripeService
{
    public function __construct()
    {
        Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD'); // Set your secret key
    }

    /**
     * Create a bank account for a connected account.
     */
    public function addExternalBankAccount($bankDetails,$user)
    {
        #Add Connecting Account

        $data = [];
       $ca = Account::create([
                  'country' => 'US',
                  'email' => $user->email,
                  'controller' => [
                    'fees' => ['payer' => 'application'],
                    'losses' => ['payments' => 'application'],
                    'stripe_dashboard' => ['type' => 'express'],
                  ],
        ]);

       $data['ca'] = $ca->id;
        // Create a token for the bank account
       
        $token = Token::create([
            'bank_account' => [
                'country' => $bankDetails['country'],//US
                'currency' => $bankDetails['currency'], //usd
                'account_holder_name' => $bankDetails['account_holder_name'],
                'account_holder_type' =>'individual', //$bankDetails['account_holder_type'],
                'routing_number' => 110000000,//$bankDetails['routing_number'],
                'account_number' => $bankDetails['account_number'],
            ]
        ]);

        $data['token'] = $token->id;

        // Attach the bank account to the Stripe account
        $account = Account::createExternalAccount(
            $ca->id,
            [
                'external_account' => $token->id,
            ]
        );

        $data['ba'] = $account->id;
        return $data;
    }

    /**
     * Create a payout to the external bank account.
     */
    public function createPayout($accountId, $amount, $currency)
    {
        return Payout::create(
            [
                'amount' => $amount, // The payout amount in cents
                'currency' => $currency,
            ],
            [
                'stripe_account' => $accountId, // The connected Stripe account ID
            ]
        );
    }


    #aggrement
    public function Agree($accc)
    {
        return AccountLink::create([
            'account' => $accc,//'acct_1PyWQc4PJepVSFuZ',//$connectedAccountId, // The connected account ID
            'refresh_url' => env('API_URL').'/api/public/failed-back/'.$accc, 
            'return_url' =>   env('API_URL').'/api/public/success-back/'.$accc,
            'type' => 'account_onboarding',
        ]);

       
    }


    #send fund to connected account
    public function TransferToConnectedAccount($amount, $connectedAccountId)
    {
       

        // Transfer funds to the connected account
        $transfer = Transfer::create([
            'amount' => $amount * 100, // Amount in cents
            'currency' => 'usd',
            'destination' => $connectedAccountId, // The connected account ID
            'transfer_group' => 'ORDER_95',
        ]);

        return $transfer;
    }
}
