<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;


class AuthenticateSeller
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
        $isSeller  = Auth::user()->userType == 'seller';
        if (Auth::check() && $isSeller) {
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
