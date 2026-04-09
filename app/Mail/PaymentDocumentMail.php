<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentDocumentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $file;

    public function __construct($user, $file)
    {
        $this->user = $user;
        $this->file = $file;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Подтверждение оплаты',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-document',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->file->get(), $this->file->getClientOriginalName())
                ->withMime($this->file->getMimeType()),
        ];
    }
}
