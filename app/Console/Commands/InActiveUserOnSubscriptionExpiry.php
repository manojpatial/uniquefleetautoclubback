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

class InActiveUserOnSubscriptionExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:deactivate-expired-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deactivate users with expired subscriptions';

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
        $expiredSubscriptions = Subscription::where('endDate', '<', now())->get();

        foreach ($expiredSubscriptions as $subscription) {
            $user = User::find($subscription->facilitatorId);
            $user->update(['status' => 'inactive']);
        }
        return Command::SUCCESS;
    }
}
