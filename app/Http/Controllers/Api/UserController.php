<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use \Carbon\Carbon;
use \App\Models\User;
use \App\Models\EmailVerification;
use App\Mail\AccountVerificationEmail;
use App\Models\Consumer;
use App\Models\Facilitator;
use App\Models\Manager;
use App\Models\Player;
use App\Models\Stat;
use App\Models\Position;
use App\Models\PlayerStat;
use App\Models\Facility;
// use App\Models\Subscription;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = config('constants.per_page');
    }

    public function getStatistics()
    {
        // Total number of facilities registered
        $totalFacilities = Facility::count();

        // Total number of users registered
        $totalUsers = User::count();

        // Total subscribers
        // $totalSubscribers = Subscription::count();
        $totalSubscribers = 5;

        // Total number of bookings made
        $totalBookings = Booking::count();

        // Return the statistics
        $data = [
            'totalFacilities' => $totalFacilities,
            'totalUsers' => $totalUsers,
            'totalSubscribers' => $totalSubscribers,
            'totalBookings' => $totalBookings,
        ];
        return R::Success('details', $data);
    }

    // snd only admin users
    public function AdminList()
    {
        $filters = $this->request->all();
        $list = User::where('userType', 'Admin');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('firstName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('lastName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['type']) && $filters['type'] != 'null') {
            $list->where('userType', $filters['type']);
        }


        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }

    public function List()
    {
        $filters = $this->request->all();
        $list = User::where('userType', 'admin');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('firstName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('lastName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['type']) && $filters['type'] != 'null') {
            $list->where('userType', $filters['type']);
        }


        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function usersList()
    {
        $filters = $this->request->all();
        $list = User::where('id', '>', 0);
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('firstName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('lastName', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['type']) && $filters['type'] != 'null') {
            $list->where('userType', $filters['type']);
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
            'email' => 'required|email|unique:users,email',
            'firstName' => 'required|string|max:100',
            // 'lastName' => 'nullable|string|max:100',
            // 'gender'  =>  'required|in:male,female,other',
            // 'dateOfBirth' =>  'nullable',
            // 'country'  => 'nullable|max:15',
            // 'address' =>  'nullable|max:200',
            // 'description' => 'nullable|max:1000',
            // 'userType' => 'required',
            'phone' => 'nullable',
            // 'verified ' => 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }


        $password = Str::random(8);
        DB::beginTransaction();
        try {

            $inputs['password'] = Hash::make($password);
            $user_data = [
                'email' => $inputs['email'],
                'firstName' => $inputs['firstName'],
                'phone' => $inputs['phone'],
                'password' => Hash::make($inputs['password']),
                // 'status' => 'inactive',
                "userType" => 'admin',
            ];
            $user = User::create($user_data);


            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $file->storeAs('images/users/', $user->id);
            }




            do {
                $code = mt_rand(1000, 9999);
            } while (EmailVerification::where('code', $code)->first());

            //$expiry = 120;
            EmailVerification::create([
                'code' => $code,
                'userId' => $user->id,
                'expiryTime' => Carbon::now()->addMinutes(10)
            ]);

            $subject = __('E-mail Verification');
            $emailData = [
                'name' => $inputs['firstName'],
                'password' => $password,
                // 'link' => "http://scoutxtra-api.codgenio.com/set-user-password/" . $code
                'link' => env('ANGULAR_BASE_URL') . "/set-password/" . $code
            ];


            //env('ANGULAR_BASE_URL') . '/verify-email/' . $code

            Mail::to($inputs['email'])
                ->send(new AccountVerificationEmail($subject, $emailData));

            //return R::Success('Verification Code Sent to your Email address!',$userId);

            $userData = User::find($user->id);

            DB::commit();
            return R::Success(__('Added successfully'), $userData);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('Error in creating user');
        }
    }

    // admin update
    public function Update()
    {
        $inputs = $this->request->all();


        $v = Validator::make($inputs, [
            'id' => 'required',
            'firstName' => 'required|string|max:100',
            'dateOfBirth' => 'nullable',
            'description' => 'nullable|max:1000',
            'phone' => 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }
        $user = User::find($inputs['id']);
        if (!$user) {
            return R::ValidationError(__('Record Not Found'));
        }
        $user_data = [
            'firstName' => $inputs['firstName'] ?? null,
            'phone' => $inputs['phone'] ?? null,
            "dateOfBirth" => $inputs['dateOfBirth'] ?? null,
            "description" => $inputs['description'] ?? null,
            // 'state' => $inputs['state'] ?? $user->state,
        ];


        DB::beginTransaction();
        try {

            $user->update($user_data);

            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $file->storeAs('images/users/', $user->id);
            }


            $data = User::with($user->userType)->find($inputs['id']);

            DB::commit();
            return R::Success(__('Updated successfully'), $data);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e);
            return R::SimpleError('Error while updating record');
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

        // $user = User::with('Userpermissions.Permission', 'Userroles.Role', 'Subscription.Plan.ServiceStations')->find($inputs['id']);
        $user = User::with([
            'Userpermissions.Permission',
            'Userroles.Role',
            'Subscription.Plan.ServiceStations' => function ($query) {
                $query->where('status', 'active');
                // Optionally, you can add more conditions if needed
                // For example:
                // $query->where('some_other_column', 'some_value');
            }
        ])->find($inputs['id']);


        if (!$user) {
            return R::SimpleError(__('User not found'));
        }

        return R::Success('data', $user);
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
            $user = User::find($inputs['id']);
            if ($user->userType == 'Facilitator') {
                Facilitator::where('userId', $user->id)->delete();
            } elseif ($user->userType == 'Consumer') {
                Consumer::where('userId', $user->id)->delete();
            }
            $user->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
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

        User::find($inputs['id'])
            ->update(['status' => 'Active']);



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

        User::find($inputs['id'])
            ->update(['status' => 'Inactive']);



        return R::Success(__('Deactivated successfully'));
    }

    public function DownloadImage($id)
    {

        $path = storage_path("app/images/users/$id");
        if (!File::exists($path)) {
            $path = public_path("images/avatars/no-thumbnail.jpg");
        }

        $file = File::get($path);
        $type = File::mimeType($path);
        $response = \Response::make($file, 200);
        $response->header("Content-Type", $type);


        return $response;
    }


    public function getUser()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        try {
            $userId = decrypt($inputs['id']);
        } catch (\Exception $e) {
            // return redirect()->away(env('ANGULAR_BASE_URL'));
            // return R::ValidationError(__('Invalid User Id'));
            return R::SimpleError(__('Invalid User Id'));
        }

        $user = User::with('Subscription.Plan')->find($userId);

        if (!$user) {
            return R::ValidationError(__('User not found'));
        }

        return R::Success('data', $user);
    }
}
