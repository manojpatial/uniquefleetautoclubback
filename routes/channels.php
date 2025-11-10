<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Events\MessageEvent;
use App\Models\ChatRoom;
use App\Models\Message;
use App\Models\User;
use App\Helpers\Response as R;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\MessageController;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});



// Broadcast::channel('chat.{id}', function ($user, $id) {
//     return Auth::user();
// });




Broadcast::channel('chat.{roomName}', function ($user, $roomName) {
    return (int) $user->id == Auth::user()->id;
});


Broadcast::channel('chatNotification', function () {
    return true;
});

Broadcast::channel('testEvent', function (Request $req) {
    return true;
});
