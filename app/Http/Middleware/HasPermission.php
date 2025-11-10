<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
use DB;
use App\Helpers\Response as R;

class HasPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $permission)
    {
        if (!Auth::check()) {
            return R::SimpleError('You are not authenticated');
        }

        if (isSuperAdmin()) {
            return $next($request);
        }

        if ($request->user()->hasPermissionViaAny($permission)) {
            return $next($request);
        } else {
            return R::SimpleError('You are not authorized.');
            // return R::SimpleError('You are not authorized. Guard: '.config("auth.defaults.guard"));
        }
    }
}
