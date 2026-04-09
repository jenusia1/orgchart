<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use function config;

class EmployeeInviteMail extends Mailable
{
    public $user;
    public $password;

    public function __construct($user, $password)
    {
        $this->user = $user;
        $this->password = $password;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Приглашение в систему ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employee-invite',
        );
    }
}
