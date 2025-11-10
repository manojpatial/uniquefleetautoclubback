<?php

namespace App\Http\Controllers\Api;

use Laravel\Socialite\Facades\Socialite;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthProviderController extends Controller
{
    //

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
    }


    public function redirect($provider)
    {
        return Socialite::driver($provider)->stateless()->redirect();
        if ($provider == 'github') {
            return Socialite::driver($provider)->stateless()->with(['scope' => ['user:email']])->redirect();
        } else {
            return Socialite::driver($provider)->stateless()->redirect();
        }
    }

    public function callback($provider)
    {
        // $user = Socialite::driver($provider)->user();
        $user = Socialite::driver($provider)->stateless()->user();
        dump($user);
        try {
            $findUser = User::where('googleId', $user->id)->first();
            if ($findUser) {
                $token = $findUser->createToken('web')->plainTextToken;
                $findUser['token'] = $token;
                return R::Success(__('Login Successful'), $findUser);
            } else {
                $newUser = User::create([
                    'firstName' => $user->name,
                    'email' => $user->email,
                    'googleId' => $user->id,
                    'password' => encrypt('123456dummy'),
                    'emailVerifiedAt' => true
                ]);

                $token = $newUser->createToken('web')->plainTextToken;
                $newUser['token'] = $token;
                return R::Success(__('Login Successful'), $newUser);
            }
        } catch (\Exception $e) {
            Log::error($e);
            return R::SimpleError(__('Error in Login.'), $e->getMessage());
        }
    }
}
