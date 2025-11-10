<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class AuthenticateSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        $isSuperAdmin  = Auth::user()->userType == 'super-admin';

        if (Auth::check() && $isSuperAdmin) {
            return $next($request);
        } else {
            return redirect('unauthorized');
        }
    }
}
