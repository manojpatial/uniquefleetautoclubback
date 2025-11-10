<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;


class AuthenticateMember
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
        $isMember  = Auth::user()->userType == 'member';
        if (Auth::check() && $isMember) {
            return $next($request);
        } else {
            return redirect('unauthorized');
        }

        // if (Auth::check() && isConsumer()) {
        //     return $next($request);
        // } else {
        //     return redirect('401');
        // }
    }
}
