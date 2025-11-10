<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, DB, Gate, File, Mail, Hash, Storage, App;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Auth;
// use Illuminate\Broadcasting\PendingBroadcast;
use App\Models\Message;
use App\Models\User;
use App\Events\MessageEvent;
use App\Events\NewMessageEvent;
use App\Mail\NewMessageEmail;
use App\Models\ChatRoom;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;


class MessageController extends Controller
{
    protected $notification;
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
        $this->factory = (new Factory)
            ->withServiceAccount(base_path('firebase_credentials.json'));
        $this->notification = Firebase::messaging();
    }



    public function List()
    {
        $filters = $this->request->all();

        $perPage = isset($filters['perPage']) ? $filters['perPage'] : $this->perPage;
        // $data = Message::with('sender', 'receiver')->where('senderId', Auth::user()->id)->where('receiverId', $filters['receiverId']);
        $data = ChatRoom::with('Messages')->where('name', $filters['room']);
        // $userId = Auth::user()->id;
        // $data = ChatRoom::with(['Messages' => function ($query) use ($userId) {
        //     $query->where('senderId', $userId);
        // }])->where('name', $filters['room']);
        return R::Success(__('Messages'), isset($filters['page']) ? $data
            ->paginate($perPage) : $data->get());
    }



    public function Add()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'receiverId' => 'required',
            'message' => 'required',
            'room' => 'required'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        DB::beginTransaction();
        try {


            // Step 1: Check if the chat room with the provided name already exists
            $existingRoom = ChatRoom::where('name', $inputs['room'])->first();

            // Step 2: If the room exists, use its ID; otherwise, create a new room
            $userRoom = $existingRoom ? $existingRoom : ChatRoom::create(['name' => $inputs['room']]);

            // Step 3: Create a message
            $auth_user = Auth::user();
            $mes = [
                'senderId' => $auth_user->id,
                'receiverId' => $inputs['receiverId'],
                'message' => $inputs['message'],
                'roomId' => $userRoom->id,
            ];
            //broadcast(new MessageEvent($mes, $inputs['room']))->toOthers();
            // broadcast(new MessageEvent($mes, $inputs['room']));
            // Log::error(broadcast(new MessageEvent($mes, $inputs['room']))->toOthers());
            Log::info('notification sent: ' . ' ' . json_encode($mes));
            $data = Message::create($mes);

            // Step 3: Broadcast the message event
            broadcast(new MessageEvent($data, $inputs['room']))->toOthers();

            // $FcmToken = User::find($inputs['receiverId'])->fcm_token;
            // $notification = [
            //     'userId' => $inputs['receiverId'],
            //     'fromUserId' => $auth_user->id,
            //     'title' => "{$auth_user->firstName}, Send You a Message",
            //     'body'  => $inputs['message'],
            //     'type'  => 'Chat',
            // ];
            // Notification::create($notification);

            // if (!empty($FcmToken)) {
            //     $title = "{$auth_user->firstName}, Send You a Message";
            //     $body = $inputs['message'];
            //     $message = CloudMessage::fromArray([
            //         'token' => $FcmToken,
            //         'notification' => [
            //             'title' => $title,
            //             'body' => $body
            //         ],
            //     ]);

            //     $this->notification->send($message);
            // };

            // Commit the database transaction
            DB::commit();
            return R::Success(__('send successfully'), $data);
        } catch (\Exception $e) {
            DB::rollback();
            // Log the error
            Log::error('Error in Add method: ' . $e->getMessage());
            // return R::SimpleError($e->getMessage());  //for dev
            return R::SimpleError('error in sending message');
        }
    }

    public function getInitiatedChatsConsumer()
    {
        $filters = $this->request->all();
        $perPage = isset($filters['perPage']) ? $filters['perPage'] : $this->perPage;

        // dd(Auth::user()->id);
        $facilitatorId = Auth::user()->id;
        $chats = Message::where('receiverId', $facilitatorId)
            ->orWhere('senderId', $facilitatorId)
            ->pluck('receiverId')
            ->merge(Message::where('receiverId', $facilitatorId)
                ->orWhere('senderId', $facilitatorId)
                ->pluck('senderId'))
            ->unique();



        //$list = User::with('Consumer')->whereIn('id', $chats)->where('userType', 'Consumer');

        $list = User::with('Consumer');
        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            // $list->whereHas('consumer', function ($query) use ($filters) {
            //     $query->where('firstName', 'like', '%' . $filters['keyword'] . '%');
            // });
            $list->where('firstName', 'like', '%' . $filters['keyword'] . '%');
        }
        // return R::Success(__('Consumer list'), $consumers);
        return R::Success(__('Consumer List'), isset($filters['page']) ? $list
            ->paginate($perPage) : $list->get());
    }


    public function TestgetInitiatedChatsConsumer()
    {
        $filters = $this->request->all();
        $perPage = isset($filters['perPage']) ? $filters['perPage'] : $this->perPage;

        // dd(Auth::user()->id);
        $facilitatorId = Auth::user()->id;


        $list = User::with('Consumer', 'Facilitator')->where('id', '>', 0);


        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            // $list->whereHas('consumer', function ($query) use ($filters) {
            //     $query->where('firstName', 'like', '%' . $filters['keyword'] . '%');
            // });
            $list->where('firstName', 'like', '%' . $filters['keyword'] . '%');
        }
        // return R::Success(__('Consumer list'), $consumers);
        return R::Success(__('Consumer List'), isset($filters['page']) ? $list
            ->paginate($perPage) : $list->get());
    }


    // consumer panel

    public function getInitiatedChatsFacility()
    {
        $filters = $this->request->all();
        $perPage = isset($filters['perPage']) ? $filters['perPage'] : $this->perPage;
        $authUserId = Auth::user()->id; // Assuming the authenticated user is a player

        // Get the list of users with whom the player has exchanged messages
        $chats = Message::where('receiverId', $authUserId)
            ->orWhere('senderId', $authUserId)
            ->pluck('receiverId')
            ->merge(Message::where('receiverId', $authUserId)
                ->orWhere('senderId', $authUserId)
                ->pluck('senderId'))
            ->unique();

        $list = User::with(['Facility'])->whereIn('id', $chats)->where('userType', 'Facilitator');
        // Fetch the unread message count and last message for each facilitator
        $facilitatorsData = [];

        foreach ($list->get() as $facilitator) {
            $unreadCount = Message::where('senderId', $facilitator->id)
                ->where('receiverId', $authUserId)
                ->where('read', false)
                ->count();

            $lastMessage = Message::where(function ($query) use ($facilitator, $authUserId) {
                $query->where('senderId', $facilitator->id)
                    ->where('receiverId', $authUserId);
            })->orWhere(function ($query) use ($facilitator, $authUserId) {
                $query->where('senderId', $authUserId)
                    ->where('receiverId', $facilitator->id);
            })->latest()->first();

            $facilitatorData = [
                'user' => $facilitator,
                'unreadCount' => $unreadCount,
                'lastMessage' => $lastMessage
            ];

            $facilitatorsData[] = $facilitatorData;
        }

        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            $list->where('firstName', 'like', '%' . $filters['keyword'] . '%');
        }

        if (isset($filters['title']) && $filters['title'] != 'null') {
            $list->whereHas('Facility', function ($query) use ($filters) {
                $query->where('title', 'like', '%' . $filters['title'] . '%');
            });
        }

        $result = isset($filters['page']) ? $list->paginate($perPage) : $list->get();

        // Modify the result to include unread message counts and last message
        foreach ($result as $facilitator) {
            foreach ($facilitatorsData as $facilitatorData) {
                if ($facilitator->id == $facilitatorData['user']->id) {
                    $facilitator->unreadCount = $facilitatorData['unreadCount'];
                    $facilitator->lastMessage = $facilitatorData['lastMessage'];
                    break;
                }
            }
        }

        return R::Success(__('Facilitator List'), $result);
    }











    public function Save()
    {
        $inputs = $this->request->all();
        try {
            DB::beginTransaction();



            // Step 1: Check if the chat room with the provided name already exists
            $existingRoom = ChatRoom::where('name', $inputs['room'])->first();

            // Step 2: If the room exists, use its ID; otherwise, create a new room
            $userRoom = $existingRoom ? $existingRoom : ChatRoom::create(['name' => $inputs['room']]);

            // Step 3: Create a message
            $auth_user = Auth::user();
            $mes = [
                'senderId' => Auth::user()->id,
                'receiverId' => $inputs['receiverId'],
                'message' => $inputs['message'],
                'roomId' => $userRoom->id,
            ];

            $data = Message::create($mes);

            // Step 3: Broadcast the message event
            broadcast(new MessageEvent($data, $inputs['room']))->toOthers();

            $user =  User::find($inputs['receiverId']);
            $FcmToken = $user->fcm_token;
            $notification = [
                'userId' => $inputs['receiverId'],
                'fromUserId' => $auth_user->id,
                'title' => "{$auth_user->firstName}, Send You a Message",
                'body'  => $inputs['message'],
                'type'  => 'Chat',
            ];
            Notification::create($notification);

            if (!empty($FcmToken)) {
                $title = "{$auth_user->firstName}, Send You a Message";
                $body = $inputs['message'];
                $message = CloudMessage::fromArray([
                    'token' => $FcmToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $body
                    ],
                ]);

                $this->notification->send($message);
            };

            // Commit the database transaction
            DB::commit();

            $subject = 'Booking Chat - A New Chat Has Been Initiated !';
            Mail::to($user->email)
                ->queue(new NewMessageEmail($subject, $data));

            return R::Success(__('send successfully'), $data);
        } catch (\Exception $e) {
            DB::rollback();
            // Log the error
            Log::error('Error in Add method of message: ' . $e->getMessage(), ['exception' => $e]);
            // return R::SimpleError($e->getMessage());
            return R::SimpleError('error in sending message');
        }
    }


    public function Read()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $service = Message::find($inputs['id']);

        if (!$service) {
            return R::SimpleError(__('No Record Found'));
        }

        $service->update(['read' => 1]);

        return R::Success(__('updated successfully'));
    }

    public function UnRead()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $service = Message::find($inputs['id']);

        if (!$service) {
            return R::SimpleError(__('No Record Found'));
        }

        $service->update(['read' => 0]);

        return R::Success(__('updated successfully'));
    }


    public function ReadAllMessages()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'room'    =>  'required',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $room = ChatRoom::where('name', $inputs['room'])->first();
        // $message = Message::where('roomId', $room->id)::where('receiverId', Auth::user()->id)->update(['read' => 1]);
        $message = Message::where('roomId', $room->id)->where('receiverId', Auth::user()->id)->update(['read' => 1]);
        return R::Success(__('updated successfully'));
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

        try {
            $message = Message::find($inputs['id']);
            $message->delete();
            return R::Success(__('deleted successfully'));
        } catch (\Exception $e) {
            Log::error($e);
            return R::SimpleError(__("Error In Del Record"));
        }
    }
}
