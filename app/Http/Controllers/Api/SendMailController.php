<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Mail\UsersMail;
use App\Models\User;
use Mail, Validator;

class SendMailController extends Controller
{
    //

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');
    }


    public function sendEmail(Request $request)
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'subject' => 'required|string',
            'recipients' => 'required|array',
            'emailContent' => 'required',
            'ids' => 'nullable|array', // Validate ids as an array
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $recipients = $inputs['recipients'];
        $userIds = $inputs['ids'] ?? [];

        $data = [
            'content' => $inputs['emailContent'],
        ];

        $emailsSent = false;

        // Handle sending emails to all users
        if (in_array('all', $recipients)) {
            $users = User::all('email');
            $emails = $users->pluck('email');

            foreach ($emails as $email) {
                Mail::to($email)->send(new UsersMail($inputs['subject'], $data));
            }
            $emailsSent = true;
        }

        // Handle other recipient types (members, admins, salepersons)
        $userTypes = [
            'members' => 'member',
            'admins' => 'admin',
            'salepersons' => 'seller',
        ];

        foreach ($userTypes as $recipientType => $userType) {
            if (in_array($recipientType, $recipients)) {
                $users = User::where('userType', $userType)->get();
                foreach ($users as $user) {
                    Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
                }
                $emailsSent = true;
            }
        }

        // Handle individual emails by user IDs
        if (in_array('individual', $recipients)) {
            if (count($userIds) > 0) {
                $users = User::whereIn('id', $userIds)->get();
                foreach ($users as $user) {
                    Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
                }
                $emailsSent = true;
            } else {
                return R::ValidationError('User IDs are required for individual recipients.');
            }
        }

        if ($emailsSent) {
            return R::Success(__("Sent Successfully"));
        } else {
            return R::ValidationError('No valid recipients found.');
        }
    }



    // public function sendEmail(Request $request)
    // {
    //     $inputs = $this->request->all();

    //     $validator = Validator::make($inputs, [
    //         'subject' => 'required|string',
    //         // 'recipients' => 'required|string',
    //         'recipients' => 'required|array',
    //         'emailContent' => 'required',
    //         'ids' => 'nullable',
    //     ]);

    //     if ($validator->fails()) {
    //         return R::ValidationError($validator->errors());
    //     }

    //     $recipients = $inputs['recipients']; // 'all','individual','members','salepersons'

    //     // $recipients = explode(",", $inputs['recipients']);
    //     $userIds = $inputs['ids'];

    //     $data = [
    //         'content' => $inputs['emailContent']
    //     ];

    //     // if ($recipients === 'all') {
    //     //     // Send the email to all users using a queue
    //     //     $users = User::where('id', '>', 0)->get(['email']);
    //     //     // Extract email addresses from the collection
    //     //     $emails = $users->pluck('email');

    //     //     // Other variables...

    //     //     // Send the email to each recipient using a queue
    //     //     foreach ($emails as $email) {
    //     //         Mail::to($email)->send(new UsersMail($inputs['subject'], $data));
    //     //     }
    //     // } elseif ($recipients === 'members' && count($userIds) > 0) {
    //     //     // Send the email to individual users using a queue
    //     //     $users = User::whereIn('id', $userIds)
    //     //         ->where('userType', 'member')
    //     //         ->get();
    //     //     foreach ($users as $user) {
    //     //         Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //     //     }
    //     // } elseif ($recipients === 'admins' && count($userIds) > 0) {
    //     //     // Send the email to individual users using a queue
    //     //     $users = User::whereIn('id', $userIds)
    //     //         ->where('userType', 'admin')
    //     //         ->get();
    //     //     foreach ($users as $user) {
    //     //         Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //     //     }
    //     // } elseif ($recipients === 'salepersons' && count($userIds) > 0) {
    //     //     // Send the email to individual users using a queue
    //     //     $users = User::whereIn('id', $userIds)
    //     //         ->where('userType', 'seller')
    //     //         ->get();
    //     //     foreach ($users as $user) {
    //     //         Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //     //     }
    //     // } elseif ($recipients === 'individual' && count($userIds) > 0) {
    //     //     // Send the email to individual users using a queue
    //     //     $users = User::whereIn('id', $userIds)->get();
    //     //     foreach ($users as $user) {
    //     //         Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //     //     }
    //     //} 
    //     if (in_array('all', $recipients)) {
    //         // Send the email to all users using a queue
    //         $users = User::where('id', '>', 0)->get(['email']);
    //         // Extract email addresses from the collection
    //         $emails = $users->pluck('email');

    //         // Other variables...

    //         // Send the email to each recipient using a queue
    //         foreach ($emails as $email) {
    //             Mail::to($email)->send(new UsersMail($inputs['subject'], $data));
    //         }
    //     }
    //     if (in_array('members', $recipients)) {
    //         $users = User::where('userType', 'member')
    //             ->get();
    //         foreach ($users as $user) {
    //             Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //         }
    //     }
    //     if (in_array('admins', $recipients)) {
    //         $users = User::where('userType', 'admin')
    //             ->get();
    //         foreach ($users as $user) {
    //             Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //         }
    //     }
    //     if (in_array('salepersons', $recipients)) {
    //         $users = User::where('userType', 'seller')
    //             ->get();
    //         foreach ($users as $user) {
    //             Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //         }
    //     }
    //     if (in_array('individual', $recipients) && count($userIds) > 0) {
    //         $users = User::whereIn('id', $userIds)->get();
    //         foreach ($users as $user) {
    //             Mail::to($user->email)->send(new UsersMail($inputs['subject'], $data));
    //         }
    //     } else {
    //         return R::ValidationError('Invalid value for recipients');
    //     }

    //     return R::Success(__("Sended Successfully"));
    // }
}