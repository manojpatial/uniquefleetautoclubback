<?php

namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    // public $sender;
    // public $receiver;
    public $roomName;
    public $message;

    public function __construct($message, $roomName)
    {
        $this->roomName = $roomName;
        $this->message = $message;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('chat.' . $this->roomName);
    }


    public function broadcastAs(): string
    {
        return 'chat';
    }


    public function broadcastWith(): array
    {
        return [
            // 'sender' => $this->sender,
            // 'receiver' => $this->receiver,
            'message' => $this->message,
        ];
    }
}
