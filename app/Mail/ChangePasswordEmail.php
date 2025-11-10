<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use \App\Models\User;

class ChangePasswordEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;
    public $emailSubject;
    public $custom_message;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($subject, $data)
    {
        $this->data = $data;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {   
        $user = $this->data;
        return $this->subject($this->emailSubject)
        ->view('emails.change-password-email');
    }
}
