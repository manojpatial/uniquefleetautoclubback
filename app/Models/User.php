<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Traits\HasRoles;
use Stripe\Customer;
use Stripe\ErrorObject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function isGuest()
    {
        return Auth::check();
    }

    public function isAdmin()
    {
        return $this->userType == 'admin' ? true : false;
    }


    public function isSuperAdmin()
    {
        return $this->userType == 'super-admin' ? true : false;
    }

    public function Seller()
    {
        return $this->hasOne('App\Models\Seller', 'userId', 'id');
    }

    public function Member()
    {
        return $this->hasOne('App\Models\Member', 'userId', 'id');
    }
    public function SubAdmin()
    {
        return $this->hasOne('App\Models\SubAdmin', 'userId', 'id');
    }

    public function inquiries()
    {
        return $this->hasMany(ContactUs::class, 'userId');
    }

    public function Cars()
    {
        return $this->hasMany(Car::class);
    }

    public function Subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
    public function State()
    {
        return $this->hasOne('App\Models\State', 'id', 'stateId');
    }

    public function hasStripeCustomer()
    {
        return !is_null($this->stripeId);
    }

    public function createStripeCustomer()
    {
        // \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
        // \Stripe\Stripe::setApiKey('sk_test_4eC39HqLyjWDarjtT1zdp7dc');
        // $this->stripe = new \Stripe\StripeClient('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');
        \Stripe\Stripe::setApiKey('sk_test_51JCe01G5JcwR7Yzwybk07X1n6rFGfsVqIPOnQkWKBSW81XzdT1tvuyN4sVA9bKGcRsgXkehrTPKBzww9OblUuaGz00soD26ftD');

        try {
            $customer = Customer::create([
                'email' => $this->email, // Use user's email for customer email
                'name' => $this->firstName, // Use user's email for customer email
            ]);

            $this->stripeId = $customer->id;
            $this->save(); // Save the Stripe customer ID on the user

            return $customer;
        } catch (ErrorObject $e) {
            Log::error($e);
            throw $e;
        }
    }

    public function stripeCustomer()
    {
        if (!$this->hasStripeCustomer()) {
            throw new \Exception('User does not have a Stripe customer');
        }

        return Customer::retrieve($this->stripeId);
    }

    public function UserPermissions()
    {
        return $this->hasMany('App\Models\ModelHasPermission', 'model_id', 'id');
    }

    public function UserRoles()
    {
        return $this->hasMany('App\Models\ModelHasRole', 'model_id', 'id');
    }

    public function hasPermissionViaAny($permission)
    {
        // $this->guard_name = 'sanctum';
        if ($this->hasPermissionTo($permission, 'sanctum')) {
            return true;
        }

        return false;
    }

    public function roleHasPermission($roleId, $permission)
    {
        // Check if the role has the given permission
        return DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $permission)
            ->exists();
    }

    /*public function Subscription()
    {
        return $this->hasOne(Subscription::class, 'userId');
    }*/

    public function Subscription()
    {
        return $this->hasMany(Subscription::class, 'userId', 'id');
    }
    public function Wallet()
    {
        return $this->hasOne('App\Models\Wallet', 'userId', 'id');
    }
}
