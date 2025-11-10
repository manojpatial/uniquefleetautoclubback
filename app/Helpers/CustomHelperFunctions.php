
<?php


if (!function_exists('isAdmin')) {
	function isAdmin()
	{
		if (!Illuminate\Support\Facades\Auth::check()) {
			return false;
		}

		return  Illuminate\Support\Facades\Auth::user()->isAdmin();
		// if (Illuminate\Support\Facades\Auth::check()) {
		// 	if (Illuminate\Support\Facades\Auth::user()->userType == 'admin') {
		// 		return true;
		// 	}
		// 	return false;
		// }
		// return;
	}
}

if (!function_exists('isConsumer')) {
	function isConsumer()
	{
		if (!Auth::check()) {
			return false;
		}

		return Auth::user()->isConsumer();
	}
}


if (!function_exists('isSuperAdmin')) {
	function isSuperAdmin()
	{
		if (!Auth::check()) {
			return false;
		}

		return Auth::user()->isSuperAdmin();
	}
}

if (!function_exists('isGuest')) {
	function isGuest()
	{
		if (!Auth::check()) {
			return true;
		} else {
			return false;
		}
	}
}
