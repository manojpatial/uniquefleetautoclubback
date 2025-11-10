<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Aloha\Twilio\Support\Laravel\FirebaseChannel;
use Aloha\Twilio\Support\Laravel\FirebaseMessage;

class FirebaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $title;
    protected $body;

    public function __construct($title, $body)
    {
        $this->title = $title;
        $this->body = $body;
    }

    public function via($notifiable)
    {
        return [FirebaseChannel::class];
    }

    public function toFirebase($notifiable)
    {
        return (new FirebaseMessage())
            ->title($this->title)
            ->body($this->body);
    }
}
