<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PromocodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $promocode;

    public function __construct($user, $promocode)
    {
        $this->user = $user;
        $this->promocode = $promocode;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Применение промокода',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.promocode',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
