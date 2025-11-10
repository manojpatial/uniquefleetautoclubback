<?php

use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use App\Helpers\Response as R;
use App\Models\ChatRoom;
use App\Models\Message;
use App\Models\User;
use BeyondCode\LaravelWebSockets\Facades\WebSocketRouter;
use BeyondCode\LaravelWebSockets\Facades\WebSocketsRouter;
use Illuminate\Support\Facades\File;
use App\Websockets\SocketHandler\SendMessageSocketHandler;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


// WebSocketsRouter::webSocket('/my-websocket', SendMessageSocketHandler::class);

// WebSockets


Route::get('/', function () {
    return view('welcome');
});

Route::get('unauthorized', function () {
    return response()->json([
        'success'   =>  false,
        'errors'    =>  'You are not Authorized!',
    ], 401);
})->name('unauthorized');


Route::get('/clear-cache', function () {
    Artisan::call('optimize:clear');
    return 'Cache cleared successfully.';
});

Route::get('/db-refresh', function () {
    Artisan::call('migrate:refresh');
    return 'Refreshed successfully.';
});

// Route::get('/db-migrate', function () {
//     Artisan::call('migrate');
//     return 'migrate successfully.';
// });

Route::get('/db-seed', function () {
    Artisan::call('db:seed');
    return 'migrate successfully.';
});

Route::get('/logs', function () {
    // Specify the path to your Laravel log file
    $logPath = storage_path('logs/laravel.log');

    // Check if the log file exists
    if (file_exists($logPath)) {
        // Read the last 1000 lines from the log file
        $logs = shell_exec('tail -n 1000 ' . $logPath);

        // Return the logs
        return '<pre>' . $logs . '</pre>';
    } else {
        // If the log file doesn't exist, return an error message
        return 'Log file not found.';
    }
});


Route::get('/clear-logs', function () {
    $logDirectory = storage_path('logs');

    $logFiles = File::glob($logDirectory . '/*.log');

    foreach ($logFiles as $logFile) {
        File::delete($logFile);
    }

    return 'All log files cleared successfully.';
});
