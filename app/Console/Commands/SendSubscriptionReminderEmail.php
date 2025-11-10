<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\StorageBookingInquiry;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Support\Facades\Mail;
// use App\Mail\StorageBooking\ContactInquiryEmailToAdmin;
use App\Mail\SubscriptionExpiryReminderEmail;
use Illuminate\Support\Facades\Log;

class SendSubscriptionReminderEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:subscription-expiry-reminder-mail';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Email to the facilitator before subscription expiry';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $subscriptions = Subscription::where('status', 'active')
            ->where('ExpiryNotificationSent', null)
            ->where('endDate', '<=', now()->addDays(1))
            ->where('endDate', '>', now())
            ->get();
        foreach ($subscriptions as $subscription) {
            $user = User::find($subscription->facilitatorId);
            if ($user) {
                $subject = 'Subscription Expiry Reminder';
                $data = [
                    'user' => $user,
                    'subscription' => $subscription
                ];
                Mail::to($user->email)->queue(new SubscriptionExpiryReminderEmail($subject, $data));
                Log::info("Subscription Expiry Mail Sent");
                $subscription->update(['ExpiryNotificationSent' => now()]);
            }
        }

        return Command::SUCCESS;
    }
}
