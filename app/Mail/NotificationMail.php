<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailTitle;
    public string $body;
    public ?string $actionUrl;

    public function __construct(string $title, string $body, ?string $actionUrl = null)
    {
        $this->mailTitle = $title;
        $this->body = $body;
        $this->actionUrl = $actionUrl;
    }

    public function build()
    {
        return $this->subject($this->mailTitle)
            ->view('emails.notification')
            ->with(['mailTitle' => $this->mailTitle, 'body' => $this->body, 'actionUrl' => $this->actionUrl]);
    }
}
