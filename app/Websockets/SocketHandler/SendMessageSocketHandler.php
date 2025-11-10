<?php

namespace App\Websockets\SocketHandler;

// use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\RFC6455\Messaging\MessageInterface;
use Ratchet\WebSocket\MessageComponentInterface;
use Illuminate\Support\Facades\Log;

class SendMessageSocketHandler extends BaseSocketHandler  implements MessageComponentInterface
{

    public function onMessage(ConnectionInterface $from, MessageInterface $msg)
    {

        // Decode the message if necessary
        // $data = json_decode($msg, true);

        // // Process the message based on its content
        // if (isset($data['action'])) {
        //     switch ($data['action']) {
        //         case 'chatMessage':
        //             $this->handleChatMessage($this->conn, $data);
        //             break;
        //             // Add cases for other actions as needed
        //     }
        // } else {
        //     // Handle unexpected messages
        // }
        Log::error('on Message');
        Log::error($msg);
        dump('In On Message');
    }
}
