<?php

namespace App\Websockets\SocketHandler;

use Ratchet\ConnectionInterface;
use Illuminate\Support\Facades\Log;
use Ratchet\WebSocket\MessageComponentInterface;

abstract class BaseSocketHandler implements MessageComponentInterface
{
    protected $connections = [];
    public function onOpen(ConnectionInterface $conn)
    {
        Log::error("message on open connection");
        Log::warning($conn);
        dump($conn);
        dump('on open connection');
        // Handle new connection
        // Extract bearer token from headers
        // $token = $this->extractTokenFromHeaders($conn->httpRequest->getHeader('Authorization'));

        // Authenticate user based on token
        // $user = $this->authenticateUser($token);

        // if ($user) {
        //     // Store connection along with user ID
        //     $this->connections[$user->id] = $conn;
        // } else {
        //     // If authentication fails, close the connection
        //     $conn->close();
        // }
    }



    public function onClose(ConnectionInterface $conn)
    {
        // Handle connection closed
        Log::error("message on close connection");
        Log::warning($conn);
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        // Handle errors
        Log::error("message on error in  connection");
        Log::warning($conn);
    }

    protected function extractTokenFromHeaders($headers)
    {
        // Extract and return bearer token from headers
        // Example: "Authorization: Bearer <token>"
        if (!empty($headers)) {
            $authorizationHeader = $headers[0];
            $token = str_replace('Bearer ', '', $authorizationHeader);
            return $token;
        }
        return null;
    }

    protected function authenticateUser($token)
    {
        // Authenticate user based on token (e.g., using Laravel Passport)
        // Return the authenticated user object or null if authentication fails
    }

    protected function removeConnection(ConnectionInterface $conn)
    {
        // Remove connection from connections array
        foreach ($this->connections as $userId => $connection) {
            if ($connection === $conn) {
                unset($this->connections[$userId]);
                break;
            }
        }
    }
}
